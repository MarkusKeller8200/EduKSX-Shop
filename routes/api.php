<?php

use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\DataExportController;
use App\Http\Controllers\Api\MyOrdersController;
use Illuminate\Support\Facades\Route;

// KONZEPT-SHOP Kapitel 7; jede Route steht in openapi/shop-v1.json
Route::middleware(['auth', 'throttle:api-account'])->group(function (): void {
    Route::prefix('me/orders')->controller(MyOrdersController::class)->group(function (): void {
        Route::middleware('can:own_orders.read')->group(function (): void {
            Route::get('/', 'index')->name('api.me.orders');
            Route::get('/{id}', 'show')->whereUuid('id');
        });
        Route::post('/', 'store')->middleware(['can:own_orders.write', 'throttle:api-orders']);
    });

    // wie «Meine Daten» in der Oberfläche nur mit frischer Bestätigung (Passkey), sonst 423
    Route::get('me/data-export', [DataExportController::class, 'show'])->middleware(['can:own_account.read', 'throttle:api-export', 'eduksx.step-up']);

    // Auswahl zum Bestellen, mit denselben Rechten wie Katalog und Warenkorb in der Oberfläche
    Route::controller(CatalogController::class)->group(function (): void {
        Route::middleware('can:products.read')->group(function (): void {
            Route::get('org/products', 'products');
            Route::get('org/product-categories', 'categories');
        });
        Route::middleware('can:own_orders.read')->group(function (): void {
            Route::get('org/units', 'units');
            Route::get('me/budgets', 'budgets');
        });
    });
});
