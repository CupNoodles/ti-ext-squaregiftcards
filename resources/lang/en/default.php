<?php

return [
    'text_settings' => 'Square Gift Cards',
    'text_settings_desc' => 'Let customers pay with Square gift cards at checkout.',
    'permission_manage' => 'Manage Square gift card settings',

    'label_enabled' => 'Accept Square gift cards at checkout',
    'label_payment_code' => 'Square account',
    'help_payment_code' => 'Gift cards use the credentials and test/live mode of this Square payment method.',
    'help_setup' => 'Gift cards use your Square payment method\'s credentials (System &gt; Settings &gt; Payments), so set that up first. Its access token needs the <code>PAYMENTS_WRITE</code> permission. Gift cards are offered whenever Square is one of the order\'s payment methods.',

    'text_title' => 'Gift card',
    'text_gift_card' => 'Gift card',
    'text_payment_name' => 'Square gift card',
    'text_gift_card_ending' => 'Gift card ending %s',
    'text_card_covers' => 'Card covers up to %s of this order.',
    'help_condition' => 'Square gift card payments. Keep it last, below taxes and fees.',
    'button_apply' => 'Apply gift card',
    'button_remove' => 'Remove',

    'error_card_form' => 'The gift card form could not be loaded. Please refresh the page and try again.',
    'error_no_balance' => 'This gift card has no balance left.',
    'error_nothing_to_pay' => 'There is nothing left to pay with a gift card.',
    'error_reenter_card' => 'Please enter your gift card again.',
    'error_balance_changed' => 'Your gift card now only covers %s. Please apply it again.',
    'error_not_a_gift_card' => 'Please use a Square gift card.',
    'error_square' => 'Square could not process the gift card. Please try again.',
    'error_too_many_attempts' => 'Too many attempts. Please wait a few minutes and try again.',
];
