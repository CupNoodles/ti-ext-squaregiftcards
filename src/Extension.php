<?php

declare(strict_types=1);

namespace CupNoodles\SquareGiftCards;

use CupNoodles\SquareGiftCards\CartConditions\GiftCard;
use CupNoodles\SquareGiftCards\Classes\GiftCardApi;
use CupNoodles\SquareGiftCards\Classes\GiftCardCheckout;
use CupNoodles\SquareGiftCards\Classes\SquareGiftCardApi;
use CupNoodles\SquareGiftCards\Classes\SquareSettings;
use CupNoodles\SquareGiftCards\Http\Requests\GiftCardSettingsRequest;
use CupNoodles\SquareGiftCards\Livewire\GiftCardForm;
use CupNoodles\SquareGiftCards\Models\GiftCardSettings;
use Igniter\Cart\Classes\CheckoutForm;
use Igniter\Cart\Models\Order;
use Igniter\System\Classes\BaseExtension;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Override;
use Throwable;

class Extension extends BaseExtension
{
    public const string FIELD = 'square_gift_card';

    #[Override]
    public function register(): void
    {
        parent::register();

        $this->app->scoped(SquareSettings::class);
        $this->app->bind(GiftCardApi::class, SquareGiftCardApi::class);
        $this->app->bind(GiftCardCheckout::class);
    }

    #[Override]
    public function boot(): void
    {
        Livewire::component(GiftCardForm::CODE, GiftCardForm::class);

        // The gift card box goes above the payment methods on the checkout
        Event::listen('checkout.form.extendFieldsBefore', function(mixed $form): void {
            if (!$form instanceof CheckoutForm || !resolve(GiftCardCheckout::class)->isAvailable()) {
                return;
            }

            $field = [self::FIELD => [
                'tab' => 'payments',
                'type' => 'partial',
                'path' => 'cupnoodles.squaregiftcards::checkout-field',
                'cssClass' => 'col-sm-12',
            ]];

            $position = array_search('payment', array_keys((array)$form->fields), true);
            $form->fields = $position === false
                ? array_merge((array)$form->fields, $field)
                : array_slice($form->fields, 0, $position, true) + $field + array_slice($form->fields, $position, null, true);
        });

        // Authorize the card before the rest of the order is paid. Errors stop the order and are
        // shown to the customer.
        Event::listen('igniter.checkout.beforePayment', function(Order $order): void {
            resolve(GiftCardCheckout::class)->authorizeForOrder($order);
        });

        Event::listen('admin.order.paymentProcessed', function(Order $order): void {
            try {
                resolve(GiftCardCheckout::class)->completeForOrder($order);
            } catch (Throwable $e) {
                Log::error('Square gift card: '.$e->getMessage());
            }
        });
    }

    public function registerCartConditions(): array
    {
        return [
            GiftCard::class => [
                'name' => GiftCard::NAME,
                'label' => 'lang:cupnoodles.squaregiftcards::default.text_gift_card',
                'description' => 'lang:cupnoodles.squaregiftcards::default.help_condition',
            ],
        ];
    }

    #[Override]
    public function registerSchedule(Schedule $schedule): void
    {
        // Release holds on gift cards of orders that were never paid
        $schedule->call(fn() => resolve(GiftCardCheckout::class)->cancelStale(60))
            ->name('cupnoodles-squaregiftcards-cancel-stale')
            ->everyFifteenMinutes()
            ->withoutOverlapping();
    }

    #[Override]
    public function registerSettings(): array
    {
        return [
            'settings' => [
                'label' => 'lang:cupnoodles.squaregiftcards::default.text_settings',
                'description' => 'lang:cupnoodles.squaregiftcards::default.text_settings_desc',
                'icon' => 'fa fa-gift',
                'model' => GiftCardSettings::class,
                'request' => GiftCardSettingsRequest::class,
                'permissions' => ['CupNoodles.SquareGiftCards.Manage'],
            ],
        ];
    }

    #[Override]
    public function registerPermissions(): array
    {
        return [
            'CupNoodles.SquareGiftCards.Manage' => [
                'description' => 'lang:cupnoodles.squaregiftcards::default.permission_manage',
                'group' => 'igniter::admin.permissions.name',
            ],
        ];
    }
}
