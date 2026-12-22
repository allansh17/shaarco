<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MobilePushToken extends Model
{
    protected $table = 'mobile_push_tokens';

    protected $fillable = [
        'token',
        'user_id',
        'platform',
        'lang',
        'app_version',
        'last_seen_at',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'user_id' => 'integer',
    ];

    /**
     * Storefront customer linked to this device token (customers.id).
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'user_id');
    }
}
