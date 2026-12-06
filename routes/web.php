<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Business\CustomerController;
use App\Http\Controllers\Business\ExpenseController;
use App\Http\Controllers\Business\InventoryController;
use App\Http\Controllers\Business\InvoiceController;
use App\Http\Controllers\Business\PaymentController;
use App\Http\Controllers\Business\ProductController;
use App\Http\Controllers\Business\PurchaseController;
use App\Http\Controllers\Business\ReportController;
use App\Http\Controllers\Business\SupplierController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperDashboard;
use App\Http\Controllers\SuperAdmin\MaintenanceController;
use App\Http\Controllers\SuperAdmin\SubscriptionController as SuperSubscriptionController;
use App\Http\Controllers\SuperAdmin\VendorController;
use App\Http\Controllers\Vendor\BusinessController;
use App\Http\Controllers\Vendor\DashboardController as VendorDashboard;
use App\Http\Controllers\Vendor\StaffController;
use App\Http\Controllers\Vendor\SubscriptionController as VendorSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        $user = auth()->user();

        return redirect()->route($user->hasRole('Super Admin') ? 'super.dashboard' : 'vendor.dashboard');
    })->name('dashboard');

    Route::get('/password/change', [PasswordController::class, 'edit'])->name('password.change');
    Route::put('/password/change', [PasswordController::class, 'update'])->name('password.update');

    Route::prefix('super')->name('super.')->group(function () {
        Route::get('/', SuperDashboard::class)->name('dashboard');
        Route::get('/maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
        Route::post('/maintenance/run', [MaintenanceController::class, 'execute'])->middleware('throttle:6,1')->name('maintenance.run');
        Route::get('/vendors', [VendorController::class, 'index'])->name('vendors.index');
        Route::post('/vendors', [VendorController::class, 'store'])->name('vendors.store');
        Route::patch('/vendors/{vendor}/status', [VendorController::class, 'updateStatus'])->name('vendors.status');
        Route::get('/subscriptions', [SuperSubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::post('/subscription-plans', [SuperSubscriptionController::class, 'storePlan'])->name('subscription-plans.store');
        Route::patch('/subscription-plans/{plan}/status', [SuperSubscriptionController::class, 'togglePlan'])->name('subscription-plans.status');
        Route::post('/subscriptions', [SuperSubscriptionController::class, 'assign'])->name('subscriptions.assign');
    });

    Route::prefix('vendor')->name('vendor.')->group(function () {
        Route::middleware('subscription')->group(function () {
            Route::get('/', VendorDashboard::class)->name('dashboard')->middleware('business');
            Route::get('/businesses', [BusinessController::class, 'index'])->name('businesses.index');
            Route::post('/businesses', [BusinessController::class, 'store'])->name('businesses.store');
            Route::post('/businesses/{business}/switch', [BusinessController::class, 'switch'])->name('businesses.switch');
            Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
            Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
            Route::delete('/staff/{staff}', [StaffController::class, 'destroy'])->name('staff.destroy');
        });
        Route::get('/subscription', [VendorSubscriptionController::class, 'index'])->name('subscription.index');
    });

    Route::prefix('business')->name('business.')->middleware(['subscription', 'business'])->group(function () {
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::patch('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::patch('/customers/{customer}/status', [CustomerController::class, 'toggleStatus'])->name('customers.status');
        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::patch('/suppliers/{supplier}/status', [SupplierController::class, 'toggleStatus'])->name('suppliers.status');
        Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/create', [PaymentController::class, 'create'])->name('payments.create');
        Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::post('/inventory/adjustments', [InventoryController::class, 'store'])->name('inventory.adjustments.store');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::patch('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::patch('/products/{product}/status', [ProductController::class, 'toggleStatus'])->name('products.status');
        Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
        Route::get('/invoices/search/products', [InvoiceController::class, 'searchProducts'])->name('invoices.search.products');
        Route::get('/invoices/search/customers', [InvoiceController::class, 'searchCustomers'])->name('invoices.search.customers');
        Route::get('/invoices/customer-phone-match', [InvoiceController::class, 'matchCustomerPhone'])->name('invoices.customer-phone-match');
        Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
        Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoices.edit');
        Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
        Route::patch('/invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('invoices.cancel');
        Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
    });
});
