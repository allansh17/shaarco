<?php

use App\Http\Controllers\Api\MobileCatalogController;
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
