<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ClosingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

// Guests can only see the login screen.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Products, ledger and barcode are visible to both admins and attendants.
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/{product}/ledger', [ProductController::class, 'ledger'])->name('products.ledger');
    Route::get('/products/{product}/barcode', [ProductController::class, 'barcode'])->name('products.barcode');

    // Sales: record + register (admins and attendants).
    Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/sales/create', [SaleController::class, 'create'])->name('sales.create');
    Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
    Route::get('/sales/search-products', [SaleController::class, 'searchProducts'])->name('sales.search-products');
    Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
    Route::get('/sales/{sale}/receipt', [SaleController::class, 'receipt'])->name('sales.receipt');
    Route::post('/customers/quick-store', [CustomerController::class, 'quickStore'])->name('customers.quick-store');

    // Debts: debtors list + customer statement + payments (admins and attendants).
    Route::get('/debts', [DebtController::class, 'index'])->name('debts.index');
    Route::get('/customers/{customer}/statement', [DebtController::class, 'statement'])->name('customers.statement');
    Route::post('/customers/{customer}/payments', [DebtController::class, 'storePayment'])->name('customers.payments.store');
    Route::get('/payments/{payment}/receipt', [DebtController::class, 'paymentReceipt'])->name('payments.receipt');

    // Admin-only routes.
    Route::middleware('admin')->group(function () {
        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::resource('customers', CustomerController::class)->except(['show']);

        Route::get('/closing', [ClosingController::class, 'index'])->name('closing.index');
        Route::get('/closing/history', [ClosingController::class, 'history'])->name('closing.history');
        Route::post('/closing', [ClosingController::class, 'store'])->name('closing.store');
        Route::get('/closing/{closing}/print', [ClosingController::class, 'print'])->name('closing.print');
        Route::put('/closing/{closing}', [ClosingController::class, 'update'])->name('closing.update');

        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        Route::get('/products/{product}/restock', [StockController::class, 'restock'])->name('products.restock');
        Route::post('/products/{product}/restock', [StockController::class, 'storeRestock'])->name('products.restock.store');
        Route::get('/products/{product}/adjust', [StockController::class, 'adjust'])->name('products.adjust');
        Route::post('/products/{product}/adjust', [StockController::class, 'storeAdjust'])->name('products.adjust.store');

        Route::post('/sales/{sale}/void', [SaleController::class, 'void'])->name('sales.void');
    });
});
