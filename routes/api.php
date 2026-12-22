<?php

use App\Http\Controllers\Api\MobileCatalogController;
use App\Http\Controllers\Api\MobilePushController;
use App\Http\Controllers\Api\MobileThumbController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Public, read-only mobile storefront catalog endpoints.
| These do not change any existing web, checkout, or admin routes.
|
*/

Route::middleware('throttle:30,1')->group(function () {
    Route::get('mobile/catalog', [MobileCatalogController::class, 'index']);
});

Route::middleware('throttle:60,1')->group(function () {
    Route::get('mobile/catalog/version', [MobileCatalogController::class, 'version']);
});

// Mobile apps register/refresh FCM device tokens here (CSRF-exempt API route).
Route::middleware('throttle:30,1')->group(function () {
    Route::post('mobile/push/register', [MobilePushController::class, 'register']);
});

// Thumbnails are fetched in bulk during mobile offline sync (hundreds/thousands
// of images). Exempt from the api group's default throttle:60,1 so sync is not
// cut off mid-download. Must exclude the parameterized name — excluding the
// ThrottleRequests class alone does not match "ThrottleRequests:60,1".
// Route remains path-safe via MobileThumbService.
Route::get('mobile/thumb/{path}', [MobileThumbController::class, 'show'])
    ->where('path', '.+')
    ->withoutMiddleware(['throttle:60,1']);
