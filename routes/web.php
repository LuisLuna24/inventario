<?php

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
    Route::resource('warehouses', WarehousesController::class)->only(['index']);
    Route::resource('cash-registers', CashRegisterController::class)->only(['index', 'show']);
    Route::get('cash-registers/{cashRegister}/sessions/{cashSession}/print', [CashRegisterController::class, 'print'])->name('cash-registers.sessions.print');

    // 3. CUSTOMERS AND SUPPLIERS
    Route::resource('customers', CustomerController::class)->only(['index', 'create', 'edit']);
    Route::resource('suppliers', SupplierController::class)->only(['index', 'create', 'edit']);
    Route::resource('identities', IdentityController::class)->only(['index', 'create', 'edit']);

    // 4. PRODUCT CATALOG
    Route::resource('categories', CategoryController::class)->only(['index']);
    Route::resource('products', ProductController::class)->only(['index', 'create', 'edit']);
    Route::resource('methods', PaymentMethodController::class)->only(['index']);

    // 5. PURCHASES
    Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'edit', 'show']);
    Route::resource('inventory-adjustments', InventoryAdjustmentController::class)->only(['index', 'create', 'show']);
    Route::view('inventory-adjustment-types', 'modules.inventory-adjustments.types')->name('inventory-adjustment-types.index');

    // 6. QUOTES AND SALES
    Route::resource('quotes', QuoteController::class)->only(['index', 'create', 'edit', 'show']);
    Route::get('sales', [SaleController::class, 'index'])->name('sales.index');
    Route::get('sales/create/{quote?}', [SaleController::class, 'create'])->name('sales.create');
    Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
    Route::post('sales/{sale}/cancel', [SaleController::class, 'cancel'])->name('sales.cancel');
});

require __DIR__.'/settings.php';
