<?php

use App\Http\Controllers\Api\MyOrdersController;
use Illuminate\Support\Facades\Route;

// Eigene Bestellungen (KONZEPT-SHOP Kapitel 7); jede Route steht in openapi/shop-v1.json
Route::middleware(['auth', 'throttle:api-account'])->prefix('me/orders')->controller(MyOrdersController::class)->group(function (): void {
    Route::middleware('can:own_orders.read')->group(function (): void {
        Route::get('/', 'index')->name('api.me.orders');
        Route::get('/{id}', 'show')->whereUuid('id');
    });
    Route::post('/', 'store')->middleware(['can:own_orders.write', 'throttle:api-orders']);
});
