<?php

use App\Http\Controllers\Admin\AccountingController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\CustomerCategoryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\QuickCreateController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showHome'])->name('home');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// كشف الحساب — رابط مستقل قابل للمشاركة (بدون دخول)
Route::get('/statement/{codeHash}/{idHash}', [AccountingController::class, 'statementByHashes'])->name('accounts.statement.public');
Route::get('/statement/{token}', [AccountingController::class, 'statement'])->name('accounts.statement.legacy');

foreach (['prd', 'srs', 'workflow'] as $doc) {
    Route::get("/{$doc}", fn () => response()->file(public_path("{$doc}.html")));
}

Route::prefix('portal')->name('portal.')->group(function () {
    Route::get('/', [PortalController::class, 'lookup'])->name('lookup');
    Route::post('/', [PortalController::class, 'track'])->middleware('throttle:10,1')->name('track');
    Route::post('/orders', [PortalController::class, 'storeOrder'])->middleware('throttle:10,1')->name('orders.store');
    Route::post('/leave', [PortalController::class, 'leave'])->name('leave');

    Route::get('/account', [PortalController::class, 'account'])->name('account');
    Route::get('/auto-track', [PortalController::class, 'autoTrack'])->name('auto-track');
    Route::post('/notifications/read', [PortalController::class, 'markNotificationsRead'])->name('notifications.read');

    Route::get('/orders/{order}', [PortalController::class, 'showOrder'])->name('orders.show');
    Route::post('/orders/{order}/proof/approve', [PortalController::class, 'approveProof'])->name('orders.proof.approve');
    Route::post('/orders/{order}/proof/revision', [PortalController::class, 'requestRevision'])->name('orders.proof.revision');
    Route::post('/orders/{order}/change-requests', [PortalController::class, 'storeChangeRequest'])->name('orders.change-requests.store');
    Route::post('/orders/{order}/reorder', [PortalController::class, 'reorder'])->name('orders.reorder');
    Route::post('/orders/{order}/client-files', [PortalController::class, 'storeClientFile'])->name('orders.client-files.store');
});

Route::middleware(['auth', 'role:staff'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->middleware('permission:dashboard.view')->name('dashboard');

    // إنشاء سريع من الـ select (+)
    Route::middleware('permission:accounts.create,customers.create,suppliers.create,items.create,customer_categories.create')->group(function () {
        Route::get('/quick/meta', [QuickCreateController::class, 'meta'])->name('quick.meta');
        Route::post('/quick/accounts', [QuickCreateController::class, 'storeAccount'])->middleware('permission:accounts.create')->name('quick.accounts');
        Route::post('/quick/suppliers', [QuickCreateController::class, 'storeSupplier'])->middleware('permission:suppliers.create')->name('quick.suppliers');
        Route::post('/quick/customers', [QuickCreateController::class, 'storeCustomer'])->middleware('permission:customers.create')->name('quick.customers');
        Route::post('/quick/items', [QuickCreateController::class, 'storeItem'])->middleware('permission:items.create')->name('quick.items');
        Route::post('/quick/customer-categories', [QuickCreateController::class, 'storeCustomerCategory'])->middleware('permission:customer_categories.create')->name('quick.customer-categories');
    });

    // الحسابات
    Route::middleware('permission:accounts.create')->group(function () {
        Route::get('/accounts/create', [AccountingController::class, 'create'])->name('accounts.create');
        Route::post('/accounts', [AccountingController::class, 'storeAccount'])->name('accounts.store');
        Route::get('/accounts/{account}/edit', [AccountingController::class, 'edit'])->name('accounts.edit');
        Route::put('/accounts/{account}', [AccountingController::class, 'update'])->name('accounts.update');
    });
    Route::middleware('permission:accounts.view,accounts.create')->group(function () {
        Route::post('/accounts/{account}/statement-link', [AccountingController::class, 'generateStatementLink'])->name('accounts.statement.link');
    });
    Route::middleware('permission:accounts.view')->group(function () {
        Route::get('/accounts', [AccountingController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/{account}', [AccountingController::class, 'show'])->name('accounts.show');
    });

    // فئات العملاء
    Route::middleware('permission:customer_categories.view')->group(function () {
        Route::get('/customer-categories', [CustomerCategoryController::class, 'index'])->name('customer-categories.index');
    });
    Route::middleware('permission:customer_categories.create')->group(function () {
        Route::get('/customer-categories/create', [CustomerCategoryController::class, 'create'])->name('customer-categories.create');
        Route::post('/customer-categories', [CustomerCategoryController::class, 'store'])->name('customer-categories.store');
        Route::get('/customer-categories/{customerCategory}/edit', [CustomerCategoryController::class, 'edit'])->name('customer-categories.edit');
        Route::put('/customer-categories/{customerCategory}', [CustomerCategoryController::class, 'update'])->name('customer-categories.update');
    });

    // المخزون — أصناف
    Route::middleware('permission:items.view')->group(function () {
        Route::get('/items', [CatalogController::class, 'index'])->name('items.index');
    });
    Route::middleware('permission:items.create')->group(function () {
        Route::get('/items/create', [CatalogController::class, 'create'])->name('items.create');
        Route::post('/items', [CatalogController::class, 'storeItem'])->name('items.store');
        Route::get('/items/{item}/edit', [CatalogController::class, 'edit'])->name('items.edit');
        Route::put('/items/{item}', [CatalogController::class, 'updateItem'])->name('items.update');
    });

    // المخزون — مجموعات
    Route::middleware('permission:item_groups.view')->group(function () {
        Route::get('/item-groups', [CatalogController::class, 'groupsIndex'])->name('groups.index');
    });
    Route::middleware('permission:item_groups.create')->group(function () {
        Route::get('/item-groups/create', [CatalogController::class, 'createGroup'])->name('groups.create');
        Route::post('/item-groups', [CatalogController::class, 'storeGroup'])->name('groups.store');
        Route::get('/item-groups/{itemGroup}/edit', [CatalogController::class, 'editGroup'])->name('groups.edit');
        Route::put('/item-groups/{itemGroup}', [CatalogController::class, 'updateGroup'])->name('groups.update');
    });

    // المخزون — أنشطة (الصفحة الرئيسية الجديدة)
    Route::get('/activities', [CatalogController::class, 'activitiesIndex'])->middleware('permission:items.view')->name('activities.index');
    Route::get('/activities/create', [CatalogController::class, 'activityCreate'])->middleware('permission:items.create')->name('activities.create');
    Route::post('/activities', [CatalogController::class, 'activityStore'])->middleware('permission:items.create')->name('activities.store');
    Route::get('/activities/{activity}/edit', [CatalogController::class, 'activityEdit'])->middleware('permission:items.create')->name('activities.edit');
    Route::put('/activities/{activity}', [CatalogController::class, 'activityUpdate'])->middleware('permission:items.create')->name('activities.update');
    Route::get('/activities/{activity}', [CatalogController::class, 'activityShow'])->middleware('permission:items.view')->name('activities.show');

    // أوامر الشراء
    Route::middleware('permission:purchase_orders.view')->group(function () {
        Route::get('/purchase-orders', [SupplierController::class, 'indexPurchaseOrders'])->name('po.index');
    });
    Route::middleware('permission:purchase_orders.create')->group(function () {
        Route::get('/purchase-orders/create', [SupplierController::class, 'createPurchaseOrder'])->name('po.create');
        Route::post('/purchase-orders', [SupplierController::class, 'storePurchaseOrder'])->name('po.store');
        Route::post('/purchase-orders/{purchaseOrder}/advance', [SupplierController::class, 'advancePurchaseOrder'])->name('po.advance');
    });

    // فواتير الشراء
    Route::middleware('permission:purchase_invoices.view')->group(function () {
        Route::get('/purchase-invoices', [SupplierController::class, 'purchaseInvoices'])->name('purchase-invoices.index');
    });
    Route::middleware('permission:purchase_invoices.create')->group(function () {
        Route::get('/purchase-invoices/create', [SupplierController::class, 'createPurchaseInvoice'])->name('purchase-invoices.create');
        Route::post('/purchase-invoices', [SupplierController::class, 'storePurchaseInvoice'])->name('purchase-invoices.store');
    });

    // الطلبات
    Route::get('/orders', [OrderController::class, 'index'])->middleware('permission:orders.view')->name('orders.index');
    Route::get('/portal-orders', [OrderController::class, 'portalOrders'])->middleware('permission:orders.view')->name('portal-orders.index');
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->middleware('permission:orders.view')->name('notifications.feed');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->middleware('permission:orders.view')->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->middleware('permission:orders.view')->name('notifications.read');
    Route::get('/kanban', [OrderController::class, 'kanban'])->middleware('permission:orders.view')->name('kanban');
    Route::get('/orders/create', [OrderController::class, 'create'])->middleware('permission:orders.create')->name('orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->middleware('permission:orders.create')->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->middleware('permission:orders.view')->name('orders.show');
    Route::get('/orders/{order}/job-ticket', [OrderController::class, 'jobTicket'])->middleware('permission:orders.view')->name('orders.job-ticket');
    Route::get('/orders/{order}/invoice-print', [OrderController::class, 'invoicePrint'])->middleware('permission:orders.view,sales_invoices.view')->name('orders.invoice-print');
    Route::middleware('permission:orders.create')->group(function () {
        Route::post('/orders/{order}/pricing', [OrderController::class, 'updatePricing'])->name('orders.pricing');
        Route::post('/orders/{order}/proof', [OrderController::class, 'uploadProof'])->name('orders.proof');
        Route::post('/orders/{order}/transition', [OrderController::class, 'transitionStage'])->name('orders.transition');
        Route::post('/orders/{order}/credit-exception', [OrderController::class, 'grantCreditException'])->name('orders.credit-exception');
        Route::post('/orders/{order}/payments', [OrderController::class, 'recordPayment'])->name('orders.payments');
        Route::post('/orders/{order}/outsource', [OrderController::class, 'storeOutsource'])->name('orders.outsource');
        Route::post('/orders/{order}/materials', [OrderController::class, 'storeMaterialIssue'])->name('orders.materials');
        Route::post('/orders/{order}/change-requests/{changeRequest}', [OrderController::class, 'handleChangeRequest'])->name('orders.change-requests.handle');
    });

    Route::middleware('permission:sales_invoices.view')->group(function () {
        Route::get('/sales-invoices', [OrderController::class, 'salesInvoices'])->name('sales-invoices.index');
    });

    // السندات
    Route::middleware('permission:vouchers.view')->group(function () {
        Route::get('/vouchers', [AccountingController::class, 'vouchersIndex'])->name('vouchers.index');
    });
    Route::middleware('permission:vouchers.create')->group(function () {
        Route::get('/vouchers/create', [AccountingController::class, 'createVoucher'])->name('vouchers.create');
        Route::post('/vouchers', [AccountingController::class, 'storeVoucher'])->name('vouchers.store');
    });

    // التحويلات
    Route::middleware('permission:transfers.view')->group(function () {
        Route::get('/transfers', [AccountingController::class, 'transfersIndex'])->name('transfers.index');
    });
    Route::middleware('permission:transfers.create')->group(function () {
        Route::get('/transfers/create', [AccountingController::class, 'createTransfer'])->name('transfers.create');
    });

    // عملاء / موردين
    Route::get('/customers', [CustomerController::class, 'index'])->middleware('permission:customers.view')->name('customers.index');
    Route::get('/customers/create', [CustomerController::class, 'create'])->middleware('permission:customers.create')->name('customers.create');
    Route::post('/customers', [CustomerController::class, 'store'])->middleware('permission:customers.create')->name('customers.store');
    Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->middleware('permission:customers.create')->name('customers.edit');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->middleware('permission:customers.create')->name('customers.update');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->middleware('permission:customers.view')->name('customers.show');
    Route::post('/customers/{customer}/ledger', [CustomerController::class, 'storeLedgerEntry'])->middleware('permission:customers.create')->name('customers.ledger.store');
    Route::get('/customers/{customer}/statement/print', [CustomerController::class, 'statementPrint'])->middleware('permission:customers.view')->name('customers.statement.print');

    Route::get('/suppliers', [SupplierController::class, 'index'])->middleware('permission:suppliers.view')->name('suppliers.index');
    Route::get('/suppliers/create', [SupplierController::class, 'create'])->middleware('permission:suppliers.create')->name('suppliers.create');
    Route::post('/suppliers', [SupplierController::class, 'storeSupplier'])->middleware('permission:suppliers.create')->name('suppliers.store');
    Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->middleware('permission:suppliers.create')->name('suppliers.edit');
    Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->middleware('permission:suppliers.create')->name('suppliers.update');

    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    });

    Route::middleware('permission:users.view')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
    });
    Route::middleware('permission:users.create')->group(function () {
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    });
    Route::middleware('permission:users.delete')->group(function () {
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    Route::middleware('permission:settings.view')->group(function () {
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    });
    Route::middleware('permission:settings.create')->group(function () {
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/telegram-test', [SettingsController::class, 'testTelegram'])->name('settings.telegram-test');
    });
});
