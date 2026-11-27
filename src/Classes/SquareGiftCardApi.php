<?php

declare(strict_types=1);

namespace CupNoodles\SquareGiftCards\Classes;

use Illuminate\Support\Facades\Log;
use Square\Environments;
use Square\Exceptions\SquareApiException;
use Square\Exceptions\SquareException;
use Square\Payments\Requests\CancelPaymentsRequest;
use Square\Payments\Requests\CompletePaymentRequest;
use Square\Payments\Requests\CreatePaymentRequest;
use Square\SquareClient;
use Square\Types\Money;

/**
 * Square Payments API calls for gift cards, using the credentials of the site's Square payment
 * method.
 */
class SquareGiftCardApi implements GiftCardApi
{
    protected ?SquareClient $client = null;

    public function __construct(protected SquareSettings $settings) {}

    public function authorize(string $sourceId, int $amount, string $currency, ?string $referenceId, string $note): array
    {
        $request = new CreatePaymentRequest([
            'sourceId' => $sourceId,
            'idempotencyKey' => (string)str()->uuid(),
            'amountMoney' => new Money(['amount' => $amount, 'currency' => $currency]),
            // Square gift cards can only be charged with partial authorization, which requires
            // delayed capture: the payment must be completed (or cancelled) afterwards.
            'autocomplete' => false,
            'acceptPartialAuthorization' => true,
            'locationId' => $this->settings->locationId(),
            'referenceId' => $referenceId ? mb_substr($referenceId, 0, 40) : null,
            'note' => mb_substr($note, 0, 500),
        ]);

        $payment = $this->call(fn() => $this->client()->payments->create($request))->getPayment();
        $card = $payment?->getCardDetails()?->getCard();

        if (!$payment?->getId() || ($card && $card->getCardBrand() !== 'SQUARE_GIFT_CARD')) {
            // The payment form only accepts gift cards, so this shouldn't happen. Release anything held.
            if ($payment?->getId()) {
                $this->cancel($payment->getId());
            }

            throw new GiftCardException(lang('cupnoodles.squaregiftcards::default.error_not_a_gift_card'));
        }

        return [
            'id' => $payment->getId(),
            'status' => (string)$payment->getStatus(),
            'amount' => (int)$payment->getAmountMoney()?->getAmount(),
            'last4' => $card?->getLast4(),
        ];
    }

    public function complete(string $paymentId): string
    {
        $response = $this->call(fn() => $this->client()->payments->complete(new CompletePaymentRequest(['paymentId' => $paymentId])));

        return (string)$response->getPayment()?->getStatus();
    }

    public function cancel(string $paymentId): string
    {
        $response = $this->call(fn() => $this->client()->payments->cancel(new CancelPaymentsRequest(['paymentId' => $paymentId])));

        return (string)$response->getPayment()?->getStatus();
    }

    protected function client(): SquareClient
    {
        return $this->client ??= new SquareClient(
            token: $this->settings->accessToken(),
            options: [
                'baseUrl' => $this->settings->isTestMode() ? Environments::Sandbox->value : Environments::Production->value,
            ],
        );
    }

    /**
     * Turns Square errors into GiftCardException, with Square's explanation for the customer.
     */
    protected function call(callable $request): mixed
    {
        try {
            return $request();
        } catch (SquareApiException $e) {
            $error = $e->getErrors()[0] ?? null;
            Log::warning('Square gift card: '.($error?->getCode() ?? $e->getStatusCode()).' '.($error?->getDetail() ?? $e->getMessage()));

            throw new GiftCardException(match ($error?->getCode()) {
                'INSUFFICIENT_FUNDS', 'GIFT_CARD_AVAILABLE_AMOUNT' => lang('cupnoodles.squaregiftcards::default.error_no_balance'),
                'CARD_TOKEN_EXPIRED', 'CARD_TOKEN_USED' => lang('cupnoodles.squaregiftcards::default.error_reenter_card'),
                default => $error?->getDetail() ?: lang('cupnoodles.squaregiftcards::default.error_square'),
            }, previous: $e);
        } catch (SquareException $e) {
            Log::warning('Square gift card: '.$e->getMessage());

            throw new GiftCardException(lang('cupnoodles.squaregiftcards::default.error_square'), previous: $e);
        }
    }
}
