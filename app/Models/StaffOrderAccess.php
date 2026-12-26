<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffOrderAccess extends Model
{
    protected $table = 'staff_order_access';

    protected $fillable = [
        'customer_id',
    ];

    protected $casts = [
        'customer_id' => 'integer',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /**
     * Whether this storefront customer currently has staff-orders access.
     */
    public static function grantsAccessTo(?int $customerId): bool
    {
        if ($customerId === null || $customerId < 1) {
            return false;
        }

        return static::query()->where('customer_id', $customerId)->exists();
    }
}
