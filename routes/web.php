<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\BatchController;
use App\Http\Controllers\Catalog\MasterController;
use App\Http\Controllers\Catalog\MedicineController;
use App\Http\Controllers\Catalog\MedicineTransferController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\Purchasing\PurchaseController;
use App\Http\Controllers\Purchasing\PurchaseOrderController;
use App\Http\Controllers\Purchasing\PurchaseReturnController;
use App\Http\Controllers\Purchasing\SupplierController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SaleReturnController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\ShopSettingController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\Stock\AdjustmentController;
use App\Http\Controllers\Stock\ExpiryController;
use App\Http\Controllers\Stock\StockAuditController;
use App\Http\Controllers\Stock\StockController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::middleware(['auth', 'auth.session', 'active'])->group(function () {
    Route::get('/', DashboardController::class)->name('home');

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.update');

    // The controller checks the permission of the chosen list.
    Route::prefix('system-settings/{type}')->name('masters.')->controller(MasterController::class)->middleware('permission:catalog.manage,expense.manage')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
    });

    Route::middleware('permission:catalog.manage')->group(function () {
        Route::get('/medicines/import', [MedicineTransferController::class, 'create'])->name('medicines.import');
        Route::post('/medicines/import', [MedicineTransferController::class, 'store'])->name('medicines.import.store');
        Route::get('/medicines/import/template', [MedicineTransferController::class, 'template'])->name('medicines.import.template');
        Route::get('/medicines/export', [MedicineTransferController::class, 'export'])->name('medicines.export');
        Route::resource('medicines', MedicineController::class)->except('show');
    });

    Route::middleware('permission:catalog.manage,purchase.create,pos.create,stock.adjust')->group(function () {
        Route::get('/medicines/search', [MedicineController::class, 'search'])->name('medicines.search');
        Route::get('/medicines/{medicine}/alternatives', [MedicineController::class, 'alternatives'])->name('medicines.alternatives');
    });

    Route::middleware('permission:purchase.create')->group(function () {
        Route::resource('suppliers', SupplierController::class);
        Route::post('/suppliers/{supplier}/payments', [SupplierController::class, 'pay'])->name('suppliers.pay');

        Route::post('/purchase-orders/low-stock', [PurchaseOrderController::class, 'fromLowStock'])->name('purchase-orders.low-stock');
        Route::resource('purchase-orders', PurchaseOrderController::class)->except('destroy');
        Route::patch('/purchase-orders/{purchase_order}/send', [PurchaseOrderController::class, 'send'])->name('purchase-orders.send');
        Route::patch('/purchase-orders/{purchase_order}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');

        Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);
        Route::resource('purchase-returns', PurchaseReturnController::class)->only(['index', 'create', 'store', 'show']);
    });

    Route::middleware('permission:purchase.create,stock.adjust')->group(function () {
        Route::get('/stock', StockController::class)->name('stock.index');
        Route::resource('batches', BatchController::class)->only(['index', 'show']);
    });

    Route::middleware('permission:pos.create')->group(function () {
        Route::resource('customers', CustomerController::class);
        Route::post('/customers/{customer}/payments', [CustomerController::class, 'collect'])->name('customers.collect');
        Route::post('/prescriptions', [PrescriptionController::class, 'store'])->name('prescriptions.store');
        Route::get('/prescriptions/{prescription}/file', [PrescriptionController::class, 'file'])->name('prescriptions.file');
    });

    Route::middleware('permission:pos.create')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos');
        Route::get('/pos/medicines', [PosController::class, 'medicines'])->name('pos.medicines');
        Route::post('/pos/quote', [PosController::class, 'quote'])->name('pos.quote');
        Route::post('/pos/sales', [PosController::class, 'store'])->name('pos.store');
        Route::get('/pos/held', [PosController::class, 'held'])->name('pos.held');
        Route::post('/pos/held', [PosController::class, 'hold'])->name('pos.hold');
        Route::delete('/pos/held/{sale}', [PosController::class, 'discard'])->name('pos.discard');
        Route::get('/customers/{customer}/prescriptions', [CustomerController::class, 'prescriptions'])->name('customers.prescriptions');
    });

    Route::middleware('permission:pos.create')->group(function () {
        Route::get('/returns/batches', [SaleReturnController::class, 'batches'])->name('returns.batches');
        Route::get('/sales/{sale}/return', [SaleReturnController::class, 'create'])->name('sales.return');
        Route::post('/sales/{sale}/return', [SaleReturnController::class, 'store'])->name('sales.return.store');
        Route::get('/returns/no-invoice', [SaleReturnController::class, 'createWithoutInvoice'])->name('returns.no-invoice');
        Route::post('/returns/no-invoice', [SaleReturnController::class, 'storeWithoutInvoice'])->middleware('throttle:10,1')->name('returns.no-invoice.store');
        Route::get('/returns', [SaleReturnController::class, 'index'])->name('returns.index');
        Route::get('/returns/{return}', [SaleReturnController::class, 'show'])->name('returns.show');
        Route::get('/returns/{return}/receipt', [SaleReturnController::class, 'receipt'])->name('returns.receipt');
    });

    Route::post('/sales/{sale}/void', [SaleController::class, 'void'])->middleware('permission:pos.void')->name('sales.void');

    Route::middleware('permission:pos.create,report.view')->group(function () {
        Route::resource('sales', SaleController::class)->only(['index', 'show']);
        Route::get('/sales/{sale}/receipt', [SaleController::class, 'receipt'])->name('sales.receipt');
        Route::get('/sales/{sale}/invoice', [SaleController::class, 'invoice'])->name('sales.invoice');
        Route::resource('shifts', ShiftController::class)->only(['index', 'store', 'show']);
        Route::patch('/shifts/{shift}/close', [ShiftController::class, 'close'])->name('shifts.close');
    });

    Route::middleware('permission:stock.adjust')->group(function () {
        Route::get('/expiry', [ExpiryController::class, 'index'])->name('expiry.index');
        Route::post('/expiry/check', [ExpiryController::class, 'check'])->name('expiry.check');
        Route::post('/expiry/write-off', [ExpiryController::class, 'writeOff'])->name('expiry.write-off');
        Route::get('/adjustments/batches', [AdjustmentController::class, 'batches'])->name('adjustments.batches');
        Route::resource('adjustments', AdjustmentController::class)->only(['index', 'store']);
    });

    Route::middleware('permission:stock.adjust,stock.audit_approve')->group(function () {
        Route::resource('stock-audits', StockAuditController::class)->only(['index', 'store', 'show', 'update']);
        Route::patch('/stock-audits/{stock_audit}/cancel', [StockAuditController::class, 'cancel'])->name('stock-audits.cancel');
        Route::patch('/stock-audits/{stock_audit}/approve', [StockAuditController::class, 'approve'])->middleware('permission:stock.audit_approve')->name('stock-audits.approve');
    });

    Route::middleware('permission:expense.manage')->group(function () {
        Route::post('/expense-categories', [ExpenseCategoryController::class, 'store'])->name('expense-categories.store');
        Route::put('/expense-categories/{category}', [ExpenseCategoryController::class, 'update'])->name('expense-categories.update');
        Route::delete('/expense-categories/{category}', [ExpenseCategoryController::class, 'destroy'])->name('expense-categories.destroy');
        Route::resource('expenses', ExpenseController::class)->except('show');
        Route::get('/expenses/{expense}/receipt', [ExpenseController::class, 'receipt'])->name('expenses.receipt');
    });

    Route::middleware('permission:report.view,report.profit')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{type}', [ReportController::class, 'show'])->name('reports.show');
        Route::get('/reports/{type}/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/reports/{type}/print', [ReportController::class, 'print'])->name('reports.print');
    });

    Route::middleware('permission:audit.view')->group(function () {
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('/login-history', [AuditLogController::class, 'logins'])->name('login-history.index');
    });

    Route::middleware('permission:backup.manage')->group(function () {
        Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('/backups', [BackupController::class, 'store'])->middleware('throttle:6,1')->name('backups.store');
        Route::get('/backups/{backup}/download', [BackupController::class, 'download'])->name('backups.download');
        Route::post('/backups/{backup}/restore', [BackupController::class, 'restore'])->middleware('throttle:6,1')->name('backups.restore');
    });

    Route::resource('staff', StaffController::class)->except('show')->parameters(['staff' => 'staff'])->middleware('permission:user.manage');

    Route::middleware('permission:role.manage')->group(function () {
        Route::get('/roles', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles', [RoleController::class, 'update'])->name('roles.update');
    });

    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/settings', [ShopSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [ShopSettingController::class, 'update'])->name('settings.update');
    });
});
