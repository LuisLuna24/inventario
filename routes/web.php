<?php

use App\Http\Controllers\TransferController;
use App\Http\Controllers\CashRegisterController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\IdentityController;
use App\Http\Controllers\InventoryAdjustmentController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\WarehousesController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    // 1. WAREHOUSES
    Route::resource('warehouses', WarehousesController::class)->only(['index'])
        ->middlewareFor('index', 'can:warehouses.view');
    Route::resource('cash-registers', CashRegisterController::class)->only(['index', 'show'])->middleware('can:cash.sessions.view');
    Route::get('cash-registers/{cashRegister}/sessions/{cashSession}/print', [CashRegisterController::class, 'print'])->name('cash-registers.sessions.print')->middleware('can:cash.sessions.view');

    // 3. CUSTOMERS AND SUPPLIERS
    Route::resource('customers', CustomerController::class)->only(['index', 'create', 'edit'])
        ->middlewareFor('index', 'can:customers.view')
        ->middlewareFor('create', 'can:customers.create')
        ->middlewareFor('edit', 'can:customers.update');
    Route::resource('suppliers', SupplierController::class)->only(['index', 'create', 'edit'])
        ->middlewareFor('index', 'can:suppliers.view')
        ->middlewareFor('create', 'can:suppliers.create')
        ->middlewareFor('edit', 'can:suppliers.update');
    Route::resource('identities', IdentityController::class)->only(['index', 'create', 'edit'])
        ->middlewareFor('index', 'can:identities.view')
        ->middlewareFor('create', 'can:identities.create')
        ->middlewareFor('edit', 'can:identities.update');

    // 4. PRODUCT CATALOG
    Route::resource('categories', CategoryController::class)->only(['index'])
        ->middlewareFor('index', 'can:categories.view');
    Route::resource('products', ProductController::class)->only(['index', 'create', 'edit'])
        ->middlewareFor('index', 'can:products.view')
        ->middlewareFor('create', 'can:products.create')
        ->middlewareFor('edit', 'can:products.update');
    Route::resource('methods', PaymentMethodController::class)->only(['index'])
        ->middlewareFor('index', 'can:methods.view');

    // 5. PURCHASES
    Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'edit', 'show'])
        ->middlewareFor('index', 'can:purchases.view')
        ->middlewareFor('create', 'can:purchases.create')
        ->middlewareFor('edit', 'can:purchases.update')
        ->middlewareFor('show', 'can:purchases.view');
    Route::get('purchases/{purchase}/pdf', [PurchaseController::class, 'pdf'])->name('purchases.pdf')->middleware('can:purchases.view');
    Route::resource('inventory-adjustments', InventoryAdjustmentController::class)->only(['index', 'create', 'show'])
        ->middlewareFor('index', 'can:inventory-adjustments.view')
        ->middlewareFor('create', 'can:inventory-adjustments.create')
        ->middlewareFor('show', 'can:inventory-adjustments.view');
    Route::resource('transfers', TransferController::class)->only(['index', 'create', 'edit', 'show'])
        ->middlewareFor(['index', 'show'], 'can:transfers.view')
        ->middlewareFor('create', 'can:transfers.create')
        ->middlewareFor('edit', 'can:transfers.update');
    Route::view('inventory-adjustment-types', 'modules.inventory-adjustments.types')->name('inventory-adjustment-types.index')->middleware('can:inventory-adjustments.types.manage');

    // EMPLOYEES AND ROLES
    Route::view('employees', 'modules.employers.employers.index')->name('employees.index')->middleware('can:employees.view');
    Route::view('roles', 'modules.employers.roles.index')->name('roles.index')->middleware('can:roles.view');

    // 6. QUOTES AND SALES
    Route::get('quotes/{quote}/pdf', [QuoteController::class, 'pdf'])->name('quotes.pdf')->middleware('can:quotes.view');
    Route::get('sales/{sale}/pdf', [SaleController::class, 'pdf'])->name('sales.pdf')->middleware('can:sales.view');
    Route::resource('quotes', QuoteController::class)->only(['index', 'create', 'edit', 'show'])
        ->middlewareFor('index', 'can:quotes.view')
        ->middlewareFor('create', 'can:quotes.create')
        ->middlewareFor('edit', 'can:quotes.update')
        ->middlewareFor('show', 'can:quotes.view');
    Route::get('sales', [SaleController::class, 'index'])->name('sales.index')->middleware('can:sales.view');
    Route::get('sales/create/{quote?}', [SaleController::class, 'create'])->name('sales.create')->middleware('can:sales.create');
    Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show')->middleware('can:sales.view');
    Route::post('sales/{sale}/cancel', [SaleController::class, 'cancel'])->name('sales.cancel')->middleware('can:sales.cancel');
});

require __DIR__ . '/settings.php';
