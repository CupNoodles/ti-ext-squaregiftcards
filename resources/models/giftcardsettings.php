<?php

use CupNoodles\SquareGiftCards\Classes\SquareSettings;

return [
    'form' => [
        'toolbar' => [
            'buttons' => [
                'save' => [
                    'label' => 'lang:igniter::admin.button_save',
                    'class' => 'btn btn-primary',
                    'data-request' => 'onSave',
                    'data-progress-indicator' => 'igniter::admin.text_saving',
                ],
            ],
        ],
        'fields' => [
            'setup' => [
                'type' => 'section',
                'comment' => 'lang:cupnoodles.squaregiftcards::default.help_setup',
                'commentHtml' => true,
            ],
            'enabled' => [
                'label' => 'lang:cupnoodles.squaregiftcards::default.label_enabled',
                'type' => 'switch',
                'default' => false,
            ],
            'payment_code' => [
                'label' => 'lang:cupnoodles.squaregiftcards::default.label_payment_code',
                'type' => 'radiotoggle',
                'options' => [SquareSettings::class, 'paymentMethodOptions'],
                'comment' => 'lang:cupnoodles.squaregiftcards::default.help_payment_code',
            ],
        ],
    ],
];
