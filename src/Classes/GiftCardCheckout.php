<?php

declare(strict_types=1);

namespace CupNoodles\SquareGiftCards\Classes;

use CupNoodles\SquareGiftCards\CartConditions\GiftCard;
use CupNoodles\SquareGiftCards\Models\GiftCardPayment;
use CupNoodles\SquareGiftCards\Models\GiftCardSettings;
use Igniter\Cart\CartCondition;
use Igniter\Cart\Classes\CartManager;
use Igniter\Cart\Classes\OrderManager;
use Igniter\Cart\Models\Order;
use Igniter\PayRegister\Models\PaymentLog;
use Igniter\System\Models\Currency;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Paying for part or all of an order with a Square gift card:
 *
 * 1. Apply: the customer enters the card. A hold for the order total tells us how much the card
 *    covers (Square approves up to the balance); it's released straight away.
 * 2. Place order: the card is authorized for its line on the order, before the rest is paid.
 * 3. Paid: once the order's payment goes through (or right away when the card covers it all), the
 *    authorization is completed (captured).
 * 4. Otherwise it's cancelled: when the card amount changes, the card is removed, or the order is
 *    abandoned (see cancelStale, run by the scheduler).
 */
class GiftCardCheckout
{
    public function __construct(
        protected GiftCardApi $api,
        protected SquareSettings $settings,
    ) {}

    /** The amount a card pays: what's on it, up to the total */
    public static function amountToApply(float $available, float $total): float
    {
        return round(max(0.0, min($available, $total)), static::decimals());
    }

    public static function toMinorUnits(float $amount): int
    {
        return (int)round($amount * (10 ** static::decimals()));
    }

    public static function fromMinorUnits(int $amount): float
    {
        return round($amount / (10 ** static::decimals()), static::decimals());
    }

    /**
     * Gift cards can be used when they're turned on, Square is set up, and Square is one of this
     * order's payment methods (eg. not excluded by the location's payment settings, which other
     * extensions may adjust per order). Other extensions can also say no through the
     * `cupnoodles.squaregiftcards.isAvailable` event.
     */
    public function isAvailable(): bool
    {
        if (!GiftCardSettings::get('enabled') || !$this->settings->isConfigured()) {
            return false;
        }

        $paymentCodes = rescue(
            fn() => resolve(OrderManager::class)->getPaymentGateways()->keys()->all(),
            [],
            false,
        );

        if (!in_array($this->settings->paymentMethod()->code, $paymentCodes, true)) {
            return false;
        }

        return Event::dispatch('cupnoodles.squaregiftcards.isAvailable', [], true) !== false;
    }

    /**
     * Step 1: finds out how much of $total the card covers, without charging it.
     *
     * @return array{amount: float, last4: ?string}
     *
     * @throws GiftCardException
     */
    public function check(string $token, float $total): array
    {
        $amount = static::toMinorUnits($total);
        if ($amount <= 0) {
            throw new GiftCardException(lang('cupnoodles.squaregiftcards::default.error_nothing_to_pay'));
        }

        $hold = $this->api->authorize($token, $amount, static::currency(), null, 'Gift card balance check');

        try {
            $this->api->cancel($hold['id']);
        } catch (Throwable $e) {
            // Square cancels uncompleted payments by itself later
            Log::warning('Square gift card: could not release balance check '.$hold['id'].': '.$e->getMessage());
        }

        if ($hold['amount'] <= 0) {
            throw new GiftCardException(lang('cupnoodles.squaregiftcards::default.error_no_balance'));
        }

        return ['amount' => static::fromMinorUnits($hold['amount']), 'last4' => $hold['last4']];
    }

    /**
     * Step 2, when the order is placed (igniter.checkout.beforePayment): authorizes the card for
     * its line on the order. A retry for the same amount (eg. after the card payment for the rest
     * failed) keeps the existing authorization.
     *
     * @throws GiftCardException
     */
    public function authorizeForOrder(Order $order): void
    {
        $amount = static::toMinorUnits($this->orderGiftCardAmount($order));
        $existing = GiftCardPayment::authorized()->where('order_id', $order->getKey())->get();

        $keep = $existing->first(fn(GiftCardPayment $payment): bool => static::toMinorUnits($payment->amount) === $amount);
        foreach ($existing as $payment) {
            if ($payment !== $keep) {
                $this->cancelPayment($payment, $order, 'Gift card amount changed');
            }
        }

        if ($amount <= 0 || $keep) {
            return;
        }

        $condition = $this->cartCondition();
        $token = $condition?->getMetaData('token');
        if (!$token) {
            $this->removeFromCart();

            throw new GiftCardException(lang('cupnoodles.squaregiftcards::default.error_reenter_card'));
        }

        try {
            $hold = $this->api->authorize(
                $token, $amount, static::currency(), (string)$order->getKey(),
                sprintf('Gift card for order #%s', $order->getKey()),
            );
        } catch (GiftCardException $e) {
            $this->removeFromCart();
            $this->log($order, 'Square gift card declined: '.$e->getMessage(), 0, ['amount' => $amount]);

            throw $e;
        }

        // Tokens can only be used once
        $condition->setMetaData('token', null);

        if ($hold['amount'] < $amount) {
            // The balance went down since the card was applied
            rescue(fn() => $this->api->cancel($hold['id']), report: false);
            $this->removeFromCart();

            throw new GiftCardException(sprintf(
                lang('cupnoodles.squaregiftcards::default.error_balance_changed'),
                currency_format(static::fromMinorUnits($hold['amount'])),
            ));
        }

        GiftCardPayment::create([
            'order_id' => $order->getKey(),
            'payment_id' => $hold['id'],
            'amount' => static::fromMinorUnits($hold['amount']),
            'currency' => static::currency(),
            'card_last4' => $hold['last4'],
            'status' => GiftCardPayment::AUTHORIZED,
        ]);

        $this->log($order,
            sprintf('Square gift card %s authorized for %s', $hold['last4'] ? 'ending '.$hold['last4'] : '', currency_format(static::fromMinorUnits($hold['amount']))),
            1, ['amount' => $amount], ['payment_id' => $hold['id'], 'status' => $hold['status']],
        );
    }

    /**
     * Step 3 (admin.order.paymentProcessed): captures the authorized gift card payments.
     */
    public function completeForOrder(Order $order): void
    {
        foreach (GiftCardPayment::authorized()->where('order_id', $order->getKey())->get() as $payment) {
            try {
                $this->api->complete($payment->payment_id);
                $payment->update(['status' => GiftCardPayment::COMPLETED, 'error' => null]);
                $this->log($order,
                    sprintf('Square gift card payment of %s completed', currency_format($payment->amount)),
                    1, [], ['payment_id' => $payment->payment_id],
                );
            } catch (Throwable $e) {
                $payment->update(['status' => GiftCardPayment::FAILED, 'error' => $e->getMessage()]);
                $this->log($order,
                    sprintf('Square gift card payment of %s could NOT be completed: %s. Check it in Square.', currency_format($payment->amount), $e->getMessage()),
                    0, [], ['payment_id' => $payment->payment_id],
                );
                Log::error('Square gift card: could not complete payment '.$payment->payment_id.' for order '.$order->getKey().': '.$e->getMessage());
            }
        }
    }

    /**
     * Step 4: releases authorizations of orders that weren't paid within $minutes, and completes
     * any whose order was paid but missed step 3.
     */
    public function cancelStale(int $minutes = 60): void
    {
        $stale = GiftCardPayment::authorized()->where('created_at', '<', now()->subMinutes($minutes))->with('order')->get();

        foreach ($stale as $payment) {
            if ($payment->order?->isPaymentProcessed()) {
                $this->completeForOrder($payment->order);
            } else {
                $this->cancelPayment($payment, $payment->order, 'Order not completed');
            }
        }
    }

    public function cartCondition(): ?CartCondition
    {
        return resolve(CartManager::class)->getCart()->getCondition(GiftCard::NAME);
    }

    public function removeFromCart(): void
    {
        resolve(CartManager::class)->getCart()->removeCondition(GiftCard::NAME);
    }

    protected function cancelPayment(GiftCardPayment $payment, ?Order $order, string $reason): void
    {
        try {
            $this->api->cancel($payment->payment_id);
            $payment->update(['status' => GiftCardPayment::CANCELLED]);
            $this->log($order,
                sprintf('Square gift card hold of %s released (%s)', currency_format($payment->amount), $reason),
                1, [], ['payment_id' => $payment->payment_id],
            );
        } catch (Throwable $e) {
            // Square cancels uncompleted payments by itself later; try again next time
            Log::warning('Square gift card: could not cancel payment '.$payment->payment_id.': '.$e->getMessage());
        }
    }

    /**
     * Adds an entry to the order's payment attempts in the admin. Written directly: the order may
     * have no payment method (when the card pays for all of it), which logPaymentAttempt needs.
     */
    protected function log(?Order $order, string $message, int $isSuccess, array $request = [], array $response = []): void
    {
        if (!$order) {
            return;
        }

        $log = new PaymentLog;
        $log->order_id = $order->getKey();
        $log->payment_code = rescue(fn() => $this->settings->paymentMethod()?->code, null, false) ?? 'square';
        $log->payment_name = lang('cupnoodles.squaregiftcards::default.text_payment_name');
        $log->message = $message;
        $log->is_success = (bool)$isSuccess;
        $log->request = $request;
        $log->response = $response;
        $log->is_refundable = false;
        $log->save();
    }

    /** The gift card line on the saved order, as a positive amount */
    protected function orderGiftCardAmount(Order $order): float
    {
        $total = $order->getOrderTotals()->firstWhere('code', GiftCard::NAME);

        return $total ? abs((float)$total->value) : 0.0;
    }

    public static function currency(): string
    {
        return (string)currency()->getUserCurrency();
    }

    public static function decimals(): int
    {
        return (int)(optional(Currency::getDefault())->decimal_position ?? 2);
    }
}
