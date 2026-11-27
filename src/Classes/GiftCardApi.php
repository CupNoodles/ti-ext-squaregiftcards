<?php

declare(strict_types=1);

namespace CupNoodles\SquareGiftCards\Classes;

/**
 * The Square calls this extension makes. Amounts are in the currency's smallest unit (cents).
 * Bound in the container so tests can swap in a fake.
 */
interface GiftCardApi
{
    /**
     * Puts a hold on up to $amount on the gift card. Square approves less when the balance is lower.
     *
     * @return array{id: string, status: string, amount: int, last4: ?string}
     *
     * @throws GiftCardException
     */
    public function authorize(string $sourceId, int $amount, string $currency, ?string $referenceId, string $note): array;

    /** Captures an authorized payment. @throws GiftCardException */
    public function complete(string $paymentId): string;

    /** Releases an authorized payment. @throws GiftCardException */
    public function cancel(string $paymentId): string;
}
