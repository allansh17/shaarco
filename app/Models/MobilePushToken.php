<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MobilePushToken extends Model
{
    protected $table = 'mobile_push_tokens';

    protected $fillable = [
        'token',
        'platform',
        'lang',
        'app_version',
        'last_seen_at',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
    ];
}
