<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AccountsController;
use App\Http\Controllers\Admin\OverviewController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\SetupController;
use App\Http\Controllers\Auth\StepUpController;
use App\Http\Controllers\Budget\BudgetApproversController;
use App\Http\Controllers\Budget\BudgetsController;
use App\Http\Controllers\Budget\OrganizationUnitsController;
use App\Http\Controllers\Budget\VouchersController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\Orders\ApprovalsController;
use App\Http\Controllers\Orders\OrderItemsController;
use App\Http\Controllers\Orders\OrdersController;
use App\Http\Controllers\Pages\InfoPages;
use App\Http\Controllers\Purchasing\CategoriesController;
use App\Http\Controllers\Purchasing\FreeRequestsController;
use App\Http\Controllers\Purchasing\ProductImportController;
use App\Http\Controllers\Purchasing\ProductsController;
use App\Http\Controllers\Purchasing\PurchaseOrdersController;
use App\Http\Controllers\Purchasing\SuppliersController;
use App\Http\Controllers\Purchasing\VatRatesController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('start'))->name('start');

Route::get('/openapi/shop-v1.json', fn () => response()->file(base_path('openapi/shop-v1.json'), ['Content-Type' => 'application/json']))->name('openapi');

// Pflichtseiten (KONZEPT-MODULVORLAGE W1–W8), ohne Anmeldung lesbar
Route::controller(InfoPages::class)->group(function (): void {
    Route::get('/hilfe', 'help')->name('help');
    Route::get('/datenschutz', 'privacy')->name('privacy');
    Route::get('/rechtliches', 'legal')->name('legal');
    Route::get('/impressum', 'imprint')->name('imprint');
    Route::get('/ki', 'ai')->name('ai');
    Route::get('/versionen', 'versions')->name('versions');
    Route::get('/entwickler', 'developers')->name('developers');
    Route::get('/api/docs', 'api')->name('api.docs');
    Route::get('/sitemap', 'sitemap')->name('sitemap');
});

// Passkey-Wege sperren die Sitzung, damit zwei gleichzeitige Anfragen nicht dieselbe Aufgabe lesen (Auth\Passkeys)
Route::middleware('guest')->controller(LoginController::class)->group(function (): void {
    Route::get('/anmelden', 'create')->name('login');
    Route::post('/anmelden/optionen', 'options')->middleware('throttle:login')->block()->name('login.options');
    Route::post('/anmelden', 'store')->middleware('throttle:login')->block()->name('login.store');
});

// Einrichtungslink: neues Konto oder Verlust des Passkeys (KONZEPT-ANMELDUNG RG4, PP6)
Route::controller(SetupController::class)->prefix('einrichten')->middleware('throttle:login')->group(function (): void {
    Route::get('/', 'show')->name('setup');
    Route::post('/nachweis', 'prove')->block()->name('setup.prove');
    Route::post('/passwort', 'password')->block()->name('setup.password');
    Route::post('/optionen', 'options')->block()->name('setup.options');
    Route::post('/passkey', 'store')->block()->name('setup.store');
    Route::get('/{token}', 'open')->where('token', '[A-Za-z0-9]{48}')->name('setup.open');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/abmelden', [LoginController::class, 'destroy'])->name('logout');

    Route::controller(StepUpController::class)->prefix('bestaetigen')->group(function (): void {
        Route::get('/', 'show')->name('eduksx.step-up');
        Route::post('/optionen', 'options')->middleware('throttle:login')->block()->name('step-up.options');
        Route::post('/', 'store')->middleware('throttle:login')->block()->name('step-up.store');
    });

    Route::controller(AccountController::class)->prefix('konto')->group(function (): void {
        Route::get('/', 'show')->middleware('can:own_account.read')->name('account');
        Route::post('/daten', 'export')->middleware(['can:own_account.read', 'eduksx.step-up'])->name('account.export');
        Route::middleware(['can:own_account.write', 'eduksx.step-up'])->group(function (): void {
            Route::post('/passkeys/optionen', 'options')->block()->name('account.passkeys.options');
            Route::post('/passkeys', 'store')->block()->name('account.passkeys.store');
            Route::delete('/passkeys/{passkey}', 'destroy')->whereUuid('passkey')->name('account.passkeys.destroy');
            Route::post('/codes', 'codes')->name('account.codes');
            Route::put('/passwort', 'password')->name('account.password');
        });
    });

    Route::get('/katalog', CatalogController::class)->middleware('can:products.read')->name('catalog');

    // Warenkorb und eigene Bestellungen (KONZEPT-SHOP Kapitel 2)
    Route::middleware('can:own_orders.read')->controller(OrdersController::class)->group(function (): void {
        Route::get('/warenkorb', 'cart')->name('cart');
        Route::get('/bestellungen', 'index')->name('orders');
        Route::get('/bestellungen/{id}', 'show')->whereUuid('id')->name('orders.show');
    });
    Route::middleware('can:own_orders.write')->group(function (): void {
        Route::controller(OrdersController::class)->group(function (): void {
            Route::delete('/warenkorb', 'destroy');
            Route::put('/bestellungen/{id}', 'update')->whereUuid('id');
            Route::put('/bestellungen/{id}/klasse', 'updateClass')->whereUuid('id');
            Route::post('/bestellungen/{id}/zurueckziehen', 'withdraw')->whereUuid('id');
            Route::post('/bestellungen/{id}/lieferung', 'receive')->whereUuid('id');
            Route::post('/bestellungen/{id}/nochmals', 'reorder')->whereUuid('id');
        });
        Route::controller(OrderItemsController::class)->prefix('bestellungen/positionen')->group(function (): void {
            Route::post('/', 'store');
            Route::put('/{item}', 'update')->whereUuid('item');
            Route::delete('/{item}', 'destroy')->whereUuid('item');
        });
    });
    // Freigaben: nur für Budgets, für die jemand heute zuständig ist; entscheiden nur mit frischer Bestätigung
    Route::controller(ApprovalsController::class)->prefix('freigaben')->group(function (): void {
        Route::middleware('can:budget_orders.read')->group(function (): void {
            Route::get('/', 'index')->name('approvals');
            Route::get('/{id}', 'show')->whereUuid('id');
        });
        Route::post('/{id}/entscheid', 'decide')->whereUuid('id')->middleware(['can:budget_orders.decide', 'eduksx.step-up']);
        Route::post('/text-entfernen', 'eraseText')->middleware(['can:order_texts.erase', 'eduksx.step-up']);
    });
    Route::middleware('can:free_requests.write')->controller(FreeRequestsController::class)->prefix('einkauf/wuensche')->group(function (): void {
        Route::get('/', 'index')->name('purchasing.requests');
        Route::get('/{id}', 'show')->whereUuid('id');
        Route::put('/{id}/positionen/{item}', 'update')->whereUuid(['id', 'item']);
        Route::post('/{id}/weitergeben', 'complete')->whereUuid('id');
        Route::post('/{id}/rueckfrage', 'sendBack')->whereUuid('id');
    });

    // Bestellen beim Lieferanten, Lieferung und Rechnungsbetrag (KONZEPT-SHOP Kapitel 2)
    Route::controller(PurchaseOrdersController::class)->prefix('einkauf/bestellungen')->group(function (): void {
        Route::middleware('can:purchasing.read')->group(function (): void {
            Route::get('/', 'index')->name('purchasing.orders');
            Route::get('/{id}', 'show')->whereUuid('id')->name('purchasing.orders.show');
            Route::get('/{id}/pdf', 'pdf')->whereUuid('id');
        });
        Route::middleware('can:purchasing.write')->group(function (): void {
            Route::get('/neu', 'create')->name('purchasing.orders.create');
            Route::post('/', 'store');
            Route::post('/freigabe', 'reprice');
            Route::put('/{id}', 'update')->whereUuid('id');
            Route::post('/{id}/lieferung', 'receive')->whereUuid('id');
            Route::delete('/lieferungen/{receipt}', 'undoReceipt')->whereUuid('receipt');
            Route::put('/{id}/rechnungen/{budget}', 'invoice')->whereUuid(['id', 'budget']);
            Route::post('/positionen/{item}/stornieren', 'cancel')->whereUuid('item');
        });
    });

    // Einkauf pflegt den Katalog (KONZEPT-SHOP Kapitel 4)
    Route::prefix('einkauf')->middleware('can:products.write')->group(function (): void {
        foreach (['artikel' => ProductsController::class, 'kategorien' => CategoriesController::class, 'lieferanten' => SuppliersController::class, 'mwst' => VatRatesController::class] as $path => $controller) {
            Route::get("/{$path}", [$controller, 'index'])->name("purchasing.{$path}");
            Route::post("/{$path}", [$controller, 'store']);
            Route::put("/{$path}/{id}", [$controller, 'update'])->whereUuid('id');
        }
        Route::controller(ProductImportController::class)->prefix('import')->group(function (): void {
            Route::get('/', 'show')->name('purchasing.import');
            Route::post('/', 'preview');
            Route::post('/uebernehmen', 'apply')->name('purchasing.import.apply');
            Route::get('/vorlage', 'template')->name('purchasing.import.template');
        });
    });

    // Budgets: lesen je nach Recht alle oder nur die eigenen, pflegen nur mit frischer Bestätigung. Auch die Seiten mit
    // Formularen verlangen sie, damit beim Speichern keine Eingabe verloren geht.
    Route::prefix('budgets')->group(function (): void {
        Route::get('/', [BudgetsController::class, 'index'])->name('budgets');
        Route::controller(VouchersController::class)->prefix('belege')->middleware(['can:budgets.export', 'eduksx.step-up'])->group(function (): void {
            Route::get('/', 'index')->name('budgets.vouchers');
            Route::get('/{id}/pdf', 'pdf')->whereUuid('id');
            Route::post('/{id}/abgelegt', 'file')->whereUuid('id');
        });
        Route::middleware(['can:budgets.write', 'eduksx.step-up'])->group(function (): void {
            Route::controller(OrganizationUnitsController::class)->prefix('einheiten')->group(function (): void {
                Route::get('/', 'index')->name('budgets.units');
                Route::post('/', 'store');
                Route::put('/{id}', 'update')->whereUuid('id');
            });
            Route::controller(BudgetsController::class)->group(function (): void {
                Route::get('/neu', 'create')->name('budgets.create');
                Route::post('/', 'store');
                Route::get('/{id}', 'show')->whereUuid('id')->name('budgets.show');
                Route::put('/{id}', 'update')->whereUuid('id');
            });
            Route::controller(BudgetApproversController::class)->prefix('{id}/zustaendige')->whereUuid(['id', 'approver'])->group(function (): void {
                Route::post('/', 'store');
                Route::delete('/{approver}', 'end');
            });
        });
    });

    // Administration: immer mit administration.access, dazu das Recht der Seite (KONZEPT-MODULVORLAGE MV1)
    Route::prefix('admin')->middleware('can:administration.access')->group(function (): void {
        Route::get('/', OverviewController::class)->name('admin');

        Route::controller(AccountsController::class)->prefix('benutzer')->group(function (): void {
            Route::get('/', 'index')->middleware('can:accounts.read')->name('admin.accounts');
            Route::post('/{user}/daten', 'export')->whereUuid('user')->middleware(['can:accounts.export', 'eduksx.step-up'])->name('admin.accounts.export');
            Route::middleware(['can:accounts.lock', 'eduksx.step-up'])->group(function (): void {
                Route::post('/{user}/sperren', 'lock')->whereUuid('user')->name('admin.accounts.lock');
                Route::post('/{user}/freigeben', 'unlock')->whereUuid('user')->name('admin.accounts.unlock');
            });
        });

        Route::controller(SystemController::class)->prefix('system')->group(function (): void {
            Route::get('/', 'show')->name('admin.system');
            Route::put('/grenzen', 'updateLimits')->middleware(['can:system.write', 'eduksx.step-up'])->name('admin.limits');
            Route::put('/impressum', 'updateImprint')->middleware('can:system.write')->name('admin.imprint');
        });
    });
});
