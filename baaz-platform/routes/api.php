<?php

use App\Http\Controllers\Api\ContentApiController;
use App\Http\Controllers\Api\ShipmentApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| BAAZ API v1 (documented at /developers)
|--------------------------------------------------------------------------
| Public:   tracking, pincode serviceability, instant rates, headless content.
| Private:  shipments: Bearer token from Portal → API keys (Laravel Sanctum).
*/
Route::prefix('v1')->name('api.')->group(function () {
    Route::middleware('throttle:api-public')->group(function () {
        Route::get('/track/{awb}', [ShipmentApiController::class, 'track'])->name('track');
        Route::post('/track', [ShipmentApiController::class, 'trackMany'])->name('track.many');
        Route::get('/pincodes/{pin}', [ShipmentApiController::class, 'pincode'])->name('pincode');
        Route::post('/rates', [ShipmentApiController::class, 'rates'])->name('rates');

        // Headless CMS: the same content the website renders, for apps / other front-ends.
        Route::get('/content/{type}', [ContentApiController::class, 'index'])
            ->whereIn('type', ['services', 'industries', 'case-studies', 'branches', 'certifications', 'leaders', 'jobs'])
            ->name('content');
    });

    Route::middleware(['auth:sanctum', 'throttle:api-private'])->group(function () {
        Route::get('/shipments', [ShipmentApiController::class, 'index'])->name('shipments.index');
        Route::post('/shipments', [ShipmentApiController::class, 'store'])->name('shipments.store');
        Route::get('/shipments/{awb}', [ShipmentApiController::class, 'show'])->name('shipments.show');
    });
});
