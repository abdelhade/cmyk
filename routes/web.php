<?php

use App\Http\Controllers\Admin\AccountingController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showHome'])->name('home');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Documentation & client presentation pages
foreach (['prd', 'srs', 'workflow'] as $doc) {
    Route::get("/{$doc}", fn () => response()->file(public_path("{$doc}.html")));
}

// Customer Portal
Route::middleware(['auth', 'role:customer'])->prefix('portal')->name('portal.')->group(function () {
    Route::get('/', [PortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/statement/print', [PortalController::class, 'statementPrint'])->name('statement.print');
    Route::post('/notifications/read', [PortalController::class, 'markNotificationsRead'])->name('notifications.read');

    Route::get('/orders/create', [PortalController::class, 'createOrder'])->name('orders.create');
    Route::post('/orders', [PortalController::class, 'storeOrder'])->name('orders.store');
    Route::get('/orders/{order}', [PortalController::class, 'showOrder'])->name('orders.show');
    Route::post('/orders/{order}/proof/approve', [PortalController::class, 'approveProof'])->name('orders.proof.approve');
    Route::post('/orders/{order}/proof/revision', [PortalController::class, 'requestRevision'])->name('orders.proof.revision');
    Route::post('/orders/{order}/change-requests', [PortalController::class, 'storeChangeRequest'])->name('orders.change-requests.store');
});

// Admin & Print Shop Staff ERP
Route::middleware(['auth', 'role:staff'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/kanban', [OrderController::class, 'kanban'])->name('kanban');

    Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/pricing', [OrderController::class, 'updatePricing'])->name('orders.pricing');
    Route::post('/orders/{order}/proof', [OrderController::class, 'uploadProof'])->name('orders.proof');
    Route::post('/orders/{order}/transition', [OrderController::class, 'transitionStage'])->name('orders.transition');
    Route::post('/orders/{order}/credit-exception', [OrderController::class, 'grantCreditException'])->name('orders.credit-exception');
    Route::post('/orders/{order}/payments', [OrderController::class, 'recordPayment'])->name('orders.payments');
    Route::post('/orders/{order}/outsource', [OrderController::class, 'storeOutsource'])->name('orders.outsource');
    Route::post('/orders/{order}/change-requests/{changeRequest}', [OrderController::class, 'handleChangeRequest'])->name('orders.change-requests.handle');

    Route::get('/items', [CatalogController::class, 'index'])->name('items.index');
    Route::post('/item-groups', [CatalogController::class, 'storeGroup'])->name('groups.store');
    Route::post('/items', [CatalogController::class, 'storeItem'])->name('items.store');

    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::post('/customers/{customer}/ledger', [CustomerController::class, 'storeLedgerEntry'])->name('customers.ledger.store');
    Route::get('/customers/{customer}/statement/print', [CustomerController::class, 'statementPrint'])->name('customers.statement.print');

    Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::post('/suppliers', [SupplierController::class, 'storeSupplier'])->name('suppliers.store');
    Route::post('/purchase-orders', [SupplierController::class, 'storePurchaseOrder'])->name('po.store');
    Route::post('/purchase-orders/{purchaseOrder}/advance', [SupplierController::class, 'advancePurchaseOrder'])->name('po.advance');

    Route::get('/accounts', [AccountingController::class, 'index'])->name('accounts.index');
    Route::post('/accounts', [AccountingController::class, 'storeAccount'])->name('accounts.store');
    Route::post('/vouchers', [AccountingController::class, 'storeVoucher'])->name('vouchers.store');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
});
