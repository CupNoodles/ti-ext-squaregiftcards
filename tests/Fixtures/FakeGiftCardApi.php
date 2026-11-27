<?php

declare(strict_types=1);

namespace CupNoodles\SquareGiftCards\Tests\Fixtures;

use CupNoodles\SquareGiftCards\Classes\GiftCardApi;
use CupNoodles\SquareGiftCards\Classes\GiftCardException;

/**
 * A Square gift card with a balance, in cents. Records every call.
 */
class FakeGiftCardApi implements GiftCardApi
{
    public array $calls = [];

    public array $usedTokens = [];

    public bool $failComplete = false;

    protected int $next = 1;

    public function __construct(public int $balance = 5000) {}

    public function authorize(string $sourceId, int $amount, string $currency, ?string $referenceId, string $note): array
    {
        $this->calls[] = ['authorize', $sourceId, $amount, $referenceId];

        if (in_array($sourceId, $this->usedTokens, true)) {
            throw new GiftCardException('Please enter your gift card again.');
        }
        $this->usedTokens[] = $sourceId;

        if ($this->balance <= 0) {
            throw new GiftCardException('This gift card has no balance left.');
        }

        return ['id' => 'pay_'.$this->next++, 'status' => 'APPROVED', 'amount' => min($amount, $this->balance), 'last4' => '1234'];
    }

    public function complete(string $paymentId): string
    {
        $this->calls[] = ['complete', $paymentId];

        if ($this->failComplete) {
            throw new GiftCardException('Payment expired');
        }

        return 'COMPLETED';
    }

    public function cancel(string $paymentId): string
    {
        $this->calls[] = ['cancel', $paymentId];

        return 'CANCELED';
    }

    public function callsOf(string $type): array
    {
        return array_values(array_filter($this->calls, fn(array $call): bool => $call[0] === $type));
    }
}
