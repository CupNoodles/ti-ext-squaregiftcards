<?php

declare(strict_types=1);

namespace CupNoodles\SquareGiftCards\CartConditions;

use CupNoodles\SquareGiftCards\Classes\GiftCardCheckout;
use Igniter\Cart\CartCondition;
use Override;

/**
 * Takes a Square gift card's available amount off the order, up to the order total. Listed after
 * every other charge (tax, fees), so the card can pay for all of it.
 *
 * Meta data: amount (available on the card, at the time it was applied), last4, token (single-use
 * Square payment token for charging it when the order is placed).
 */
class GiftCard extends CartCondition
{
    public const string NAME = 'squareGiftCard';

    public ?int $priority = 900;

    public bool $removeable = true;

    #[Override]
    public function getLabel(): string
    {
        $last4 = $this->getMetaData('last4');

        return $last4
            ? sprintf(lang('cupnoodles.squaregiftcards::default.text_gift_card_ending'), $last4)
            : lang('cupnoodles.squaregiftcards::default.text_gift_card');
    }

    #[Override]
    public function beforeApply(): ?bool
    {
        if ((float)$this->getMetaData('amount', 0) <= 0) {
            return false;
        }

        // Eg. Square can't be used for this order any more
        return resolve(GiftCardCheckout::class)->isAvailable() ? null : false;
    }

    #[Override]
    public function calculate($subTotal)
    {
        $this->calculatedValue = GiftCardCheckout::amountToApply((float)$this->getMetaData('amount', 0), (float)$subTotal);

        return round((float)$subTotal - $this->calculatedValue, GiftCardCheckout::decimals());
    }

    /** Negative, like other discounts, so order totals add up */
    #[Override]
    public function getValue()
    {
        return 0 - (float)$this->calculatedValue;
    }
}
