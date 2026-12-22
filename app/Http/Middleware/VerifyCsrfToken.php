<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array
     */
    protected $except = [
        'upload_ck_image', // Add your route here
        // Mobile WebView / native can POST FCM tokens with session cookies.
        'mobile/push/register',
        'mobile/push/unlink',
    ];
}

