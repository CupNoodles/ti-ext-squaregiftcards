<?php

declare(strict_types=1);

namespace CupNoodles\SquareGiftCards\Classes;

use CupNoodles\SquareGiftCards\Models\GiftCardSettings;
use Igniter\PayRegister\Models\Payment;
use Igniter\PayRegister\Payments\Square;

/**
 * Square credentials, taken from the site's Square payment method (Sales > Payments) so they're
 * only entered once.
 */
class SquareSettings
{
    protected ?Payment $payment = null;

    protected bool $loaded = false;

    /** The Square payment method gift cards use */
    public function paymentMethod(): ?Payment
    {
        if (!$this->loaded) {
            $this->loaded = true;
            $code = GiftCardSettings::get('payment_code');
            $this->payment = Payment::query()
                ->where('class_name', Square::class)
                ->when($code, fn($query) => $query->where('code', $code))
                ->orderBy('priority')
                ->first();
        }

        return $this->payment;
    }

    public static function paymentMethodOptions(): array
    {
        return Payment::query()->where('class_name', Square::class)->orderBy('priority')->pluck('name', 'code')->all();
    }

    public function isConfigured(): bool
    {
        return $this->paymentMethod() && $this->appId() && $this->locationId() && $this->accessToken();
    }

    public function isTestMode(): bool
    {
        return $this->paymentMethod()?->transaction_mode !== 'live';
    }

    public function appId(): ?string
    {
        return $this->value('app_id');
    }

    public function locationId(): ?string
    {
        return $this->value('location_id');
    }

    public function accessToken(): ?string
    {
        return $this->value('access_token');
    }

    protected function value(string $key): ?string
    {
        $value = $this->paymentMethod()?->{($this->isTestMode() ? 'test_' : 'live_').$key};

        return is_string($value) && $value !== '' ? $value : null;
    }
}
