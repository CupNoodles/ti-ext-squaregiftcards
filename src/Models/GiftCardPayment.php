<?php

declare(strict_types=1);

namespace CupNoodles\SquareGiftCards\Models;

use Igniter\Cart\Models\Order;
use Igniter\Flame\Database\Model;

/**
 * A Square gift card payment for an order: authorized when the order is placed, completed once
 * the order is paid, or cancelled.
 *
 * @property int $id
 * @property int $order_id
 * @property string $payment_id Square payment ID
 * @property float $amount
 * @property string $currency
 * @property string|null $card_last4
 * @property string $status authorized, completed, cancelled or failed
 * @property string|null $error
 */
class GiftCardPayment extends Model
{
    public const string AUTHORIZED = 'authorized';

    public const string COMPLETED = 'completed';

    public const string CANCELLED = 'cancelled';

    public const string FAILED = 'failed';

    protected $table = 'cupnoodles_square_gift_card_payments';

    public $timestamps = true;

    protected $fillable = ['order_id', 'payment_id', 'amount', 'currency', 'card_last4', 'status', 'error'];

    protected $casts = [
        'order_id' => 'integer',
        'amount' => 'float',
    ];

    public $relation = [
        'belongsTo' => [
            'order' => [Order::class, 'foreignKey' => 'order_id'],
        ],
    ];

    public function scopeAuthorized($query)
    {
        return $query->where('status', self::AUTHORIZED);
    }
}
