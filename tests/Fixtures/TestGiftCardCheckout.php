<?php

declare(strict_types=1);

namespace CupNoodles\SquareGiftCards\Tests\Fixtures;

use CupNoodles\SquareGiftCards\CartConditions\GiftCard;
use CupNoodles\SquareGiftCards\Classes\GiftCardCheckout;
use Igniter\Cart\CartCondition;

/** GiftCardCheckout with a stand-alone gift card condition instead of the session cart */
class TestGiftCardCheckout extends GiftCardCheckout
{
    public ?GiftCard $condition = null;

    public bool $removed = false;

    public function cartCondition(): ?CartCondition
    {
        return $this->condition;
    }

    public function removeFromCart(): void
    {
        $this->removed = true;
        $this->condition = null;
    }
}
