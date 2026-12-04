<?php

use App\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

// Semua endpoint: /api/v1/... (stateless, Bearer token Sanctum => tidak memerlukan CSRF cookie)
Route::prefix('v1')->group(function () {
    Route::post('auth/register', [Api\AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('auth/login', [Api\AuthController::class, 'login'])->middleware('throttle:api-auth');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('auth/me', [Api\AuthController::class, 'me']);
        Route::post('auth/logout', [Api\AuthController::class, 'logout']);

        Route::get('master', Api\MasterController::class);

        Route::get('orders', [Api\ServiceOrderController::class, 'index']);
        Route::get('orders/{order}', [Api\ServiceOrderController::class, 'show']);
        Route::get('orders/{order}/tracking', [Api\ServiceOrderController::class, 'tracking']);

        // customer
        Route::middleware('role:customer')->group(function () {
            Route::get('devices', [Api\DeviceController::class, 'index']);
            Route::post('devices', [Api\DeviceController::class, 'store']);
            Route::post('orders', [Api\ServiceOrderController::class, 'store']);
            Route::post('orders/{order}/estimates/{estimate}', [Api\ServiceOrderController::class, 'respondEstimate'])->whereNumber('estimate');
        });

        // admin & teknisi (status) ; admin (pembayaran)
        Route::post('orders/{order}/status', [Api\ServiceOrderController::class, 'status'])->middleware('role:admin,technician');
        Route::post('orders/{order}/payments', [Api\ServiceOrderController::class, 'storePayment'])->middleware('role:admin');
    });
});
