<?php

declare(strict_types=1);

namespace CupNoodles\SquareGiftCards\Livewire;

use CupNoodles\SquareGiftCards\CartConditions\GiftCard;
use CupNoodles\SquareGiftCards\Classes\GiftCardCheckout;
use CupNoodles\SquareGiftCards\Classes\GiftCardException;
use CupNoodles\SquareGiftCards\Classes\SquareSettings;
use Igniter\Cart\Classes\CartManager;
use Igniter\System\Facades\Assets;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * "Apply a gift card" box on the checkout, added to the checkout form by the extension. Square's
 * own gift card field collects the card number, so it never reaches this site.
 */
final class GiftCardForm extends Component
{
    public const string CODE = 'cupnoodles-squaregiftcards::gift-card-form';

    public ?string $errorMessage = null;

    public function mount(): void
    {
        if (!$this->checkout()->isAvailable()) {
            return;
        }

        $settings = resolve(SquareSettings::class);
        Assets::addJs('https://'.($settings->isTestMode() ? 'sandbox.' : '').'web.squarecdn.com/v1/square.js', 'square-js');
        Assets::addJs('cupnoodles.squaregiftcards::/js/giftcard.js', 'square-gift-card-js');
    }

    public function render(): View
    {
        $settings = resolve(SquareSettings::class);
        $condition = $this->checkout()->cartCondition();

        return view('cupnoodles.squaregiftcards::livewire.gift-card-form', [
            'available' => $this->checkout()->isAvailable(),
            'appId' => $settings->appId(),
            'locationId' => $settings->locationId(),
            'applied' => $condition && (float)$condition->getMetaData('amount', 0) > 0,
            'last4' => $condition?->getMetaData('last4'),
            'appliedAmount' => $condition ? abs((float)$condition->getValue()) : 0,
            'cardAmount' => (float)$condition?->getMetaData('amount', 0),
        ]);
    }

    /**
     * @param string $checkToken Used to see how much the card covers
     * @param string $payToken Kept to charge the card when the order is placed
     */
    public function apply(string $checkToken, string $payToken): void
    {
        $this->errorMessage = null;

        $key = 'square-gift-card:'.session()->getId();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->errorMessage = lang('cupnoodles.squaregiftcards::default.error_too_many_attempts');

            return;
        }
        RateLimiter::hit($key, 600);

        $checkout = $this->checkout();
        if (!$checkout->isAvailable()) {
            return;
        }

        // The total without any card applied before
        $checkout->removeFromCart();
        $cartManager = resolve(CartManager::class);
        $total = (float)$cartManager->getCart()->total();

        try {
            $result = $checkout->check($checkToken, $total);
        } catch (GiftCardException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $cartManager->applyCondition(GiftCard::NAME, [
            'amount' => $result['amount'],
            'last4' => $result['last4'],
            'token' => $payToken,
        ]);

        $this->dispatch('square-gift-card:changed');
    }

    public function remove(): void
    {
        $this->errorMessage = null;
        $this->checkout()->removeFromCart();
        $this->dispatch('square-gift-card:changed');
    }

    public function showError(string $message): void
    {
        $this->errorMessage = $message;
    }

    protected function checkout(): GiftCardCheckout
    {
        return resolve(GiftCardCheckout::class);
    }
}
