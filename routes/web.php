<?php

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WelcomeController; // <-- تأكد من وجود هذا
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\POSController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [WelcomeController::class, 'show'])->name('welcome');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('can:dashboard_access')->name('dashboard');

    // Sales
    Route::resource('customers', CustomerController::class)->except(['show'])->middleware('can:customers_access');
    Route::resource('quotations', QuotationController::class)->except(['edit','update','destroy'])->middleware('can:invoices_access');
    Route::post('quotations/{quotation}/convert-to-invoice', [QuotationController::class, 'convertToInvoice'])->name('quotations.convertToInvoice')->middleware('can:invoices_create');
    Route::patch('quotations/{quotation}/status', [QuotationController::class, 'updateStatus'])->name('quotations.updateStatus')->middleware('can:invoices_edit');
    Route::resource('invoices', InvoiceController::class)->except(['edit', 'update', 'destroy'])->middleware('can:invoices_access');
    Route::post('/invoices/{invoice}/payments', [PaymentController::class, 'store'])->middleware('can:payments_create')->name('payments.store');
   


    // Purchases
    Route::resource('suppliers', SupplierController::class)->except(['show'])->middleware('can:products_access');
    Route::resource('purchases', PurchaseController::class)->except(['edit', 'update', 'destroy'])->middleware('can:products_access');

    // Operations
    Route::resource('products', ProductController::class)->except(['show'])->middleware('can:products_access');
    Route::resource('expense-categories', ExpenseCategoryController::class)->except(['show'])->middleware('can:expenses_access');
    Route::resource('expenses', ExpenseController::class)->except(['show'])->middleware('can:expenses_access');

    // Reports
    Route::get('reports', [ReportController::class, 'index'])->middleware('can:dashboard_access')->name('reports.index');
    Route::get('reports/customer-statement', [ReportController::class, 'customerStatement'])->middleware('can:dashboard_access')->name('reports.customerStatement');

    // Administration
    Route::get('users', [UserController::class, 'index'])->middleware('can:users_access')->name('users.index');
    Route::get('users/create', [UserController::class, 'create'])->middleware('can:users_create')->name('users.create');
    Route::post('users', [UserController::class, 'store'])->middleware('can:users_create')->name('users.store');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->middleware('can:users_edit')->name('users.edit');
    Route::put('users/{user}', [UserController::class, 'update'])->middleware('can:users_edit')->name('users.update');
    Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware('can:users_delete')->name('users.destroy');
    Route::get('settings', [SettingController::class, 'index'])->name('settings.index')->middleware('can:users_access');
    Route::post('settings', [SettingController::class, 'update'])->name('settings.update')->middleware('can:users_access');
    Route::get('activity-log', [ActivityLogController::class, 'index'])->name('activity-log.index')->middleware('can:users_access');

    // POS
        // مسارات نقاط البيع
    Route::get('/pos', [POSController::class, 'index'])->name('pos.index');
    Route::get('/pos/search-products', [POSController::class, 'searchProducts'])->name('pos.search-products');
    Route::get('/pos/search-customers', [POSController::class, 'searchCustomers'])->name('pos.search-customers');
    Route::post('/pos/quick-sale', [POSController::class, 'quickSale'])->name('pos.quick-sale');
    Route::get('/pos/receipt/{invoice}', [POSController::class, 'receipt'])->name('pos.receipt');
    Route::post('/pos/hold', [POSController::class, 'hold'])->name('pos.hold');
    Route::get('/pos/holds', [POSController::class, 'getHolds'])->name('pos.holds');
    Route::get('/pos/resume/{holdId}', [POSController::class, 'resumeHold'])->name('pos.resume');

    

    // مسارات الإعدادات المحسّنة

    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/reset-defaults', [SettingController::class, 'resetToDefaults'])->name('settings.reset-defaults');
    Route::post('/settings/test-email', [SettingController::class, 'testEmail'])->name('settings.test-email');
    Route::post('/settings/clear-cache', [SettingController::class, 'clearCache'])->name('settings.clear-cache');
    Route::post('/settings/generate-backup', [SettingController::class, 'generateBackup'])->name('settings.generate-backup');
      // مسارات الفواتير المحسّنة
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoices.edit');
    Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
    Route::delete('/invoices/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy');
    
    // مسارات إضافية للفواتير
    Route::post('/invoices/{invoice}/send', [InvoiceController::class, 'send'])->name('invoices.send');
    Route::post('/invoices/{invoice}/void', [InvoiceController::class, 'void'])->name('invoices.void');
    Route::get('/invoices/{invoice}/credit-note', [InvoiceController::class, 'createCreditNote'])->name('invoices.createCreditNote');
    Route::post('/invoices/{invoice}/credit-note', [InvoiceController::class, 'storeCreditNote'])->name('invoices.storeCreditNote');


});

require __DIR__.'/auth.php';