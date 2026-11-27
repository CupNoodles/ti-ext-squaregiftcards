<?php

declare(strict_types=1);

namespace CupNoodles\SquareGiftCards\Tests\Classes;

use CupNoodles\SquareGiftCards\CartConditions\GiftCard;
use CupNoodles\SquareGiftCards\Classes\GiftCardCheckout;
use CupNoodles\SquareGiftCards\Classes\GiftCardException;
use CupNoodles\SquareGiftCards\Classes\SquareSettings;
use CupNoodles\SquareGiftCards\Models\GiftCardPayment;
use CupNoodles\SquareGiftCards\Tests\Fixtures\FakeGiftCardApi;
use CupNoodles\SquareGiftCards\Tests\Fixtures\TestGiftCardCheckout;
use Igniter\Cart\Models\Order;

function checkout(FakeGiftCardApi $api): TestGiftCardCheckout
{
    return new TestGiftCardCheckout($api, new SquareSettings);
}

function giftCardCondition(array $metaData): GiftCard
{
    $condition = new GiftCard(['name' => GiftCard::NAME, 'sessionKey' => 'test-gift-card-'.uniqid()]);
    $condition->setMetaData($metaData);

    return $condition;
}

/** An order whose totals include a gift card line of -$amount */
function orderPayingWithCard(float $amount, bool $processed = false): Order
{
    $order = Order::factory()->create(['order_total' => 10, 'processed' => $processed, 'status_id' => $processed ? 1 : 0]);
    $order->totals()->create(['code' => GiftCard::NAME, 'title' => 'Gift card', 'value' => -$amount, 'priority' => 900, 'is_summable' => true]);

    return $order;
}

it('uses the card up to the total', function(): void {
    expect(GiftCardCheckout::amountToApply(50.0, 32.45))->toBe(32.45)
        ->and(GiftCardCheckout::amountToApply(20.0, 32.45))->toBe(20.0)
        ->and(GiftCardCheckout::amountToApply(20.0, -5.0))->toBe(0.0);
});

it('converts amounts to cents and back without float errors', function(): void {
    expect(GiftCardCheckout::toMinorUnits(19.99))->toBe(1999)
        ->and(GiftCardCheckout::toMinorUnits(0.29))->toBe(29)
        ->and(GiftCardCheckout::toMinorUnits(1.005))->toBe(101)
        ->and(GiftCardCheckout::fromMinorUnits(1999))->toBe(19.99);
});

it('takes the gift card line off the total, as a negative value', function(): void {
    $condition = giftCardCondition(['amount' => 20.0]);

    expect($condition->calculate(32.45))->toBe(12.45)
        ->and($condition->getValue())->toBe(-20.0);

    $condition = giftCardCondition(['amount' => 50.0]);
    expect($condition->calculate(32.45))->toBe(0.0)
        ->and($condition->getValue())->toBe(-32.45);
});

it('finds how much the card covers and releases the hold', function(): void {
    $api = new FakeGiftCardApi(balance: 2000);

    $result = checkout($api)->check('tok_check', 32.45);

    expect($result)->toBe(['amount' => 20.0, 'last4' => '1234'])
        ->and($api->callsOf('authorize')[0][2])->toBe(3245)
        ->and($api->callsOf('cancel'))->toHaveCount(1);
});

it('refuses a card with no balance', function(): void {
    checkout(new FakeGiftCardApi(balance: 0))->check('tok_check', 10.0);
})->throws(GiftCardException::class);

it('authorizes the card for its line when the order is placed', function(): void {
    $api = new FakeGiftCardApi(balance: 5000);
    $checkout = checkout($api);
    $checkout->condition = giftCardCondition(['amount' => 50.0, 'token' => 'tok_pay']);
    $order = orderPayingWithCard(32.45);

    $checkout->authorizeForOrder($order);

    $payment = GiftCardPayment::where('order_id', $order->getKey())->sole();
    expect($payment->status)->toBe(GiftCardPayment::AUTHORIZED)
        ->and($payment->amount)->toBe(32.45)
        ->and($payment->card_last4)->toBe('1234')
        ->and($api->callsOf('authorize')[0])->toBe(['authorize', 'tok_pay', 3245, (string)$order->getKey()])
        ->and($checkout->condition->getMetaData('token'))->toBeNull()
        ->and($api->callsOf('complete'))->toBeEmpty();
});

it('keeps the authorization when the order is placed again for the same amount', function(): void {
    $api = new FakeGiftCardApi;
    $checkout = checkout($api);
    $checkout->condition = giftCardCondition(['amount' => 50.0, 'token' => 'tok_pay']);
    $order = orderPayingWithCard(20.0);

    $checkout->authorizeForOrder($order);
    $checkout->authorizeForOrder($order); // eg. the card payment for the rest failed, customer retries

    expect($api->callsOf('authorize'))->toHaveCount(1)
        ->and($api->callsOf('cancel'))->toBeEmpty()
        ->and(GiftCardPayment::authorized()->count())->toBe(1);
});

it('releases the authorization and asks for the card again when the amount changes', function(): void {
    $api = new FakeGiftCardApi;
    $checkout = checkout($api);
    $checkout->condition = giftCardCondition(['amount' => 50.0, 'token' => 'tok_pay']);
    $order = orderPayingWithCard(20.0);
    $checkout->authorizeForOrder($order);

    $order->totals()->where('code', GiftCard::NAME)->update(['value' => -25.0]);

    expect(fn() => $checkout->authorizeForOrder($order->fresh()))->toThrow(GiftCardException::class);
    expect($api->callsOf('cancel'))->toHaveCount(1)
        ->and(GiftCardPayment::authorized()->count())->toBe(0)
        ->and($checkout->removed)->toBeTrue();
});

it('releases the authorization when the card is removed before the order is placed again', function(): void {
    $api = new FakeGiftCardApi;
    $checkout = checkout($api);
    $checkout->condition = giftCardCondition(['amount' => 50.0, 'token' => 'tok_pay']);
    $order = orderPayingWithCard(20.0);
    $checkout->authorizeForOrder($order);

    $order->totals()->where('code', GiftCard::NAME)->delete();
    $checkout->authorizeForOrder($order->fresh());

    expect($api->callsOf('cancel'))->toHaveCount(1)
        ->and(GiftCardPayment::first()->status)->toBe(GiftCardPayment::CANCELLED);
});

it('stops the order when the balance dropped since the card was applied', function(): void {
    $api = new FakeGiftCardApi(balance: 1500);
    $checkout = checkout($api);
    $checkout->condition = giftCardCondition(['amount' => 20.0, 'token' => 'tok_pay']);
    $order = orderPayingWithCard(20.0);

    expect(fn() => $checkout->authorizeForOrder($order))->toThrow(GiftCardException::class);
    expect($api->callsOf('cancel'))->toHaveCount(1)
        ->and(GiftCardPayment::count())->toBe(0)
        ->and($checkout->removed)->toBeTrue();
});

it('does nothing for orders without a gift card', function(): void {
    $api = new FakeGiftCardApi;
    $order = Order::factory()->create();

    checkout($api)->authorizeForOrder($order);

    expect($api->calls)->toBeEmpty();
});

it('completes the authorization once the order is paid', function(): void {
    $api = new FakeGiftCardApi;
    $checkout = checkout($api);
    $checkout->condition = giftCardCondition(['amount' => 50.0, 'token' => 'tok_pay']);
    $order = orderPayingWithCard(20.0);
    $checkout->authorizeForOrder($order);

    $checkout->completeForOrder($order);
    $checkout->completeForOrder($order); // only once

    expect($api->callsOf('complete'))->toHaveCount(1)
        ->and(GiftCardPayment::first()->status)->toBe(GiftCardPayment::COMPLETED);
});

it('records a failed completion for staff to check', function(): void {
    $api = new FakeGiftCardApi;
    $api->failComplete = true;
    $checkout = checkout($api);
    $checkout->condition = giftCardCondition(['amount' => 50.0, 'token' => 'tok_pay']);
    $order = orderPayingWithCard(20.0);
    $checkout->authorizeForOrder($order);

    $checkout->completeForOrder($order);

    $payment = GiftCardPayment::first();
    expect($payment->status)->toBe(GiftCardPayment::FAILED)
        ->and($payment->error)->toBe('Payment expired')
        ->and($order->payment_logs()->where('is_success', 0)->count())->toBe(1);
});

it('releases holds of orders that were never paid, and completes paid ones', function(): void {
    $api = new FakeGiftCardApi;
    $checkout = checkout($api);

    $abandoned = orderPayingWithCard(10.0);
    $checkout->condition = giftCardCondition(['amount' => 50.0, 'token' => 'tok_a']);
    $checkout->authorizeForOrder($abandoned);

    $paid = orderPayingWithCard(10.0, processed: true);
    $checkout->condition = giftCardCondition(['amount' => 50.0, 'token' => 'tok_b']);
    $checkout->authorizeForOrder($paid);

    $recent = orderPayingWithCard(10.0);
    $checkout->condition = giftCardCondition(['amount' => 50.0, 'token' => 'tok_c']);
    $checkout->authorizeForOrder($recent);

    GiftCardPayment::whereIn('order_id', [$abandoned->getKey(), $paid->getKey()])->update(['created_at' => now()->subHours(2)]);

    $checkout->cancelStale(60);

    expect(GiftCardPayment::where('order_id', $abandoned->getKey())->value('status'))->toBe(GiftCardPayment::CANCELLED)
        ->and(GiftCardPayment::where('order_id', $paid->getKey())->value('status'))->toBe(GiftCardPayment::COMPLETED)
        ->and(GiftCardPayment::where('order_id', $recent->getKey())->value('status'))->toBe(GiftCardPayment::AUTHORIZED);
});
