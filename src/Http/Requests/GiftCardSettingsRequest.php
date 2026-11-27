<?php

declare(strict_types=1);

namespace CupNoodles\SquareGiftCards\Http\Requests;

use CupNoodles\SquareGiftCards\Classes\SquareSettings;
use Igniter\System\Classes\FormRequest;
use Illuminate\Validation\Rule;

class GiftCardSettingsRequest extends FormRequest
{
    public function attributes(): array
    {
        return [
            'enabled' => lang('cupnoodles.squaregiftcards::default.label_enabled'),
            'payment_code' => lang('cupnoodles.squaregiftcards::default.label_payment_code'),
        ];
    }

    public function rules(): array
    {
        return [
            'enabled' => ['boolean'],
            'payment_code' => ['nullable', 'string', Rule::in(array_keys(SquareSettings::paymentMethodOptions()))],
        ];
    }
}
