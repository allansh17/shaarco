<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MobilePushLog extends Model
{
    protected $table = 'mobile_push_logs';

    protected $fillable = [
        'title',
        'body',
        'target_url',
        'image_url',
        'audience',
        'sent_by',
        'status',
        'response_summary',
    ];
}
