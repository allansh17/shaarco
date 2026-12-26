<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffOrderStatus extends Model
{
    public const STATUS_NEW = 'new';
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_READY = 'ready';
    public const STATUS_DELIVERED = 'delivered';

    protected $table = 'staff_order_statuses';

    protected $fillable = [
        'order_id',
        'status',
        'updated_by_customer_id',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'updated_by_customer_id' => 'integer',
    ];

    /**
     * @return string[]
     */
    public static function allowedStatuses(): array
    {
        return [
            self::STATUS_NEW,
            self::STATUS_PREPARING,
            self::STATUS_READY,
            self::STATUS_DELIVERED,
        ];
    }

    public static function forOrder(int $orderId): self
    {
        return static::query()->firstOrNew(
            ['order_id' => $orderId],
            ['status' => self::STATUS_NEW]
        );
    }
}
