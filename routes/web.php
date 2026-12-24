<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\AdvanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\CompanyLoginController;
use App\Http\Controllers\Auth\PlatformLoginController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\BundleController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CommissionController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\Platform\CompanyController as PlatformCompanyController;
use App\Http\Controllers\Platform\DashboardController as PlatformDashboardController;
use App\Http\Controllers\Platform\SupportController as PlatformSupportController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\Public\BookingPortalController;
use App\Http\Controllers\PurchaseInvoiceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShiftReportController;
use App\Http\Controllers\StockCountController;
use App\Http\Controllers\StockIssueController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// الصفحة العامة الأولى: تعرض الشركات الموجودة وروابط الدخول والحجز.
Route::get('/', LandingController::class)->name('landing');

/*
|--------------------------------------------------------------------------
| لوحة المنصة (Platform / Super Admin)
|--------------------------------------------------------------------------
| - محمية بحارس منفصل تمامًا: auth:platform.
| - لا تشترك مع مستخدمي الشركات في الجلسة أو الجدول.
| - فيها إدارة الشركات والدخول بالنيابة وتذاكر الدعم.
*/
Route::prefix('platform')->name('platform.')->group(function (): void {
    Route::middleware('guest:platform')->group(function (): void {
        Route::get('login', [PlatformLoginController::class, 'create'])->name('login');
        Route::post('login', [PlatformLoginController::class, 'store'])->name('login.attempt');
    });

    Route::middleware(['auth:platform', 'platform.active'])->group(function (): void {
        Route::get('/', PlatformDashboardController::class)->name('dashboard');
        Route::post('logout', [PlatformLoginController::class, 'destroy'])->name('logout');
        Route::post('stop-impersonate', [PlatformCompanyController::class, 'stopImpersonation'])->name('stop-impersonate');

        Route::get('support', [PlatformSupportController::class, 'index'])->name('support.index');
        Route::post('support/{ticket}/reply', [PlatformSupportController::class, 'reply'])->name('support.reply');

        Route::get('companies', [PlatformCompanyController::class, 'index'])->name('companies.index');
        Route::get('companies/create', [PlatformCompanyController::class, 'create'])->name('companies.create');
        Route::post('companies', [PlatformCompanyController::class, 'store'])->name('companies.store');
        Route::get('companies/{company}', [PlatformCompanyController::class, 'show'])->name('companies.show');
        Route::post('companies/{company}/status', [PlatformCompanyController::class, 'updateStatus'])->name('companies.status');
        Route::post('companies/{company}/impersonate', [PlatformCompanyController::class, 'impersonate'])->name('companies.impersonate');
    });
});

/*
|--------------------------------------------------------------------------
| بوابة الحجز العامة (بدون تسجيل دخول)
|--------------------------------------------------------------------------
| - متاحة لأي عميل عبر رابط الشركة: /book/{slug}.
| - المتحكم يفعّل سياق الشركة يدويًا لأن هذه المسارات ليست داخل مجموعة الشركة.
*/
Route::get('book/{company:slug}', [BookingPortalController::class, 'show'])->name('booking.portal');
Route::post('book/{company:slug}', [BookingPortalController::class, 'store'])->name('booking.store');

/*
|--------------------------------------------------------------------------
| بوابة الشركة (معزولة حسب الشركة)
|--------------------------------------------------------------------------
| - البادئة {company:slug}: كل رابط يحمل معرف الشركة النصي.
| - وسيط ResolveCompany يُثبّت سياق الشركة قبل ربط الموديلات.
| - المصادقة auth:web ثم company.user (التأكد أن المستخدم من نفس الشركة ونشط).
| - كل عملية إدارية محمية بصلاحية can:module.action.
*/
Route::prefix('{company:slug}')
    ->where(['company' => '[a-z0-9\-]+'])
    ->name('company.')
    ->group(function (): void {
        Route::middleware('guest:web')->group(function (): void {
            Route::get('login', [CompanyLoginController::class, 'create'])->name('login');
            Route::post('login', [CompanyLoginController::class, 'store'])->name('login.attempt');
        });

        Route::post('logout', [CompanyLoginController::class, 'destroy'])
            ->middleware('auth:web')
            ->name('logout');

        Route::middleware(['auth:web', 'company.user'])->group(function (): void {
            Route::get('/', DashboardController::class)->name('dashboard');
            Route::get('pos', PosController::class)->middleware('can:pos.operate')->name('pos');

            Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
            Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
            Route::get('invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
            Route::post('invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('invoices.cancel');

            Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
            Route::get('customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
            Route::post('customers/{customer}/wallet', [CustomerController::class, 'adjustWallet'])->middleware('can:customers.update')->name('customers.wallet');
            Route::post('customers/{customer}/loyalty', [CustomerController::class, 'adjustLoyalty'])->middleware('can:customers.update')->name('customers.loyalty');
            Route::post('customers/{customer}/vehicles', [CustomerController::class, 'storeVehicle'])->middleware('can:vehicles.create')->name('customers.vehicles.store');

            Route::get('catalog', [CatalogController::class, 'index'])->name('catalog.index');
            Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
            Route::get('subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');

            // Services
            Route::middleware('can:services.view')->group(function (): void {
                Route::get('services', [ServiceController::class, 'index'])->name('services.index');
            });
            Route::get('services/create', [ServiceController::class, 'create'])->middleware('can:services.create')->name('services.create');
            Route::post('services', [ServiceController::class, 'store'])->middleware('can:services.create')->name('services.store');
            Route::get('services/{service}/edit', [ServiceController::class, 'edit'])->middleware('can:services.update')->name('services.edit');
            Route::put('services/{service}', [ServiceController::class, 'update'])->middleware('can:services.update')->name('services.update');
            Route::delete('services/{service}', [ServiceController::class, 'destroy'])->middleware('can:services.delete')->name('services.destroy');

            // Bundles
            Route::get('bundles', [BundleController::class, 'index'])->middleware('can:bundles.view')->name('bundles.index');
            Route::get('bundles/create', [BundleController::class, 'create'])->middleware('can:bundles.create')->name('bundles.create');
            Route::post('bundles', [BundleController::class, 'store'])->middleware('can:bundles.create')->name('bundles.store');
            Route::get('bundles/{bundle}/edit', [BundleController::class, 'edit'])->middleware('can:bundles.update')->name('bundles.edit');
            Route::put('bundles/{bundle}', [BundleController::class, 'update'])->middleware('can:bundles.update')->name('bundles.update');
            Route::delete('bundles/{bundle}', [BundleController::class, 'destroy'])->middleware('can:bundles.delete')->name('bundles.destroy');

            // Subscription plans
            Route::get('plans', [PlanController::class, 'index'])->middleware('can:subscriptions.view')->name('plans.index');
            Route::get('plans/create', [PlanController::class, 'create'])->middleware('can:subscriptions.create')->name('plans.create');
            Route::post('plans', [PlanController::class, 'store'])->middleware('can:subscriptions.create')->name('plans.store');
            Route::get('plans/{plan}/edit', [PlanController::class, 'edit'])->middleware('can:subscriptions.update')->name('plans.edit');
            Route::put('plans/{plan}', [PlanController::class, 'update'])->middleware('can:subscriptions.update')->name('plans.update');
            Route::delete('plans/{plan}', [PlanController::class, 'destroy'])->middleware('can:subscriptions.delete')->name('plans.destroy');

            // Items & inventory operations
            Route::get('items', [ItemController::class, 'index'])->middleware('can:inventory.view')->name('items.index');
            Route::get('items/create', [ItemController::class, 'create'])->middleware('can:inventory.create')->name('items.create');
            Route::post('items', [ItemController::class, 'store'])->middleware('can:inventory.create')->name('items.store');
            Route::get('items/{item}/edit', [ItemController::class, 'edit'])->middleware('can:inventory.update')->name('items.edit');
            Route::put('items/{item}', [ItemController::class, 'update'])->middleware('can:inventory.update')->name('items.update');
            Route::delete('items/{item}', [ItemController::class, 'destroy'])->middleware('can:inventory.delete')->name('items.destroy');

            Route::get('stock-issues', [StockIssueController::class, 'index'])->middleware('can:inventory.view')->name('stock-issues.index');
            Route::get('stock-issues/create', [StockIssueController::class, 'create'])->middleware('can:inventory.issue')->name('stock-issues.create');
            Route::post('stock-issues', [StockIssueController::class, 'store'])->middleware('can:inventory.issue')->name('stock-issues.store');

            Route::get('stock-counts', [StockCountController::class, 'index'])->middleware('can:inventory.view')->name('stock-counts.index');
            Route::get('stock-counts/create', [StockCountController::class, 'create'])->middleware('can:inventory.post')->name('stock-counts.create');
            Route::post('stock-counts', [StockCountController::class, 'store'])->middleware('can:inventory.post')->name('stock-counts.store');
            Route::get('stock-counts/{stockCount}', [StockCountController::class, 'show'])->middleware('can:inventory.view')->name('stock-counts.show');
            Route::post('stock-counts/{stockCount}/post', [StockCountController::class, 'post'])->middleware('can:inventory.post')->name('stock-counts.post');

            Route::get('suppliers', [SupplierController::class, 'index'])->middleware('can:purchases.view')->name('suppliers.index');
            Route::get('suppliers/create', [SupplierController::class, 'create'])->middleware('can:purchases.create')->name('suppliers.create');
            Route::post('suppliers', [SupplierController::class, 'store'])->middleware('can:purchases.create')->name('suppliers.store');
            Route::get('suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->middleware('can:purchases.update')->name('suppliers.edit');
            Route::put('suppliers/{supplier}', [SupplierController::class, 'update'])->middleware('can:purchases.update')->name('suppliers.update');
            Route::delete('suppliers/{supplier}', [SupplierController::class, 'destroy'])->middleware('can:purchases.delete')->name('suppliers.destroy');

            Route::get('purchases', [PurchaseInvoiceController::class, 'index'])->middleware('can:purchases.view')->name('purchases.index');
            Route::get('purchases/create', [PurchaseInvoiceController::class, 'create'])->middleware('can:purchases.create')->name('purchases.create');
            Route::post('purchases', [PurchaseInvoiceController::class, 'store'])->middleware('can:purchases.create')->name('purchases.store');
            Route::get('purchases/{purchaseInvoice}', [PurchaseInvoiceController::class, 'show'])->middleware('can:purchases.view')->name('purchases.show');
            Route::post('purchases/{purchaseInvoice}/post', [PurchaseInvoiceController::class, 'post'])->middleware('can:purchases.post')->name('purchases.post');
            Route::post('purchases/{purchaseInvoice}/pay', [PurchaseInvoiceController::class, 'pay'])->middleware('can:purchases.update')->name('purchases.pay');
            Route::delete('purchases/{purchaseInvoice}', [PurchaseInvoiceController::class, 'destroy'])->middleware('can:purchases.delete')->name('purchases.destroy');

            Route::get('transfers', [StockTransferController::class, 'index'])->middleware('can:transfers.view')->name('transfers.index');
            Route::get('transfers/create', [StockTransferController::class, 'create'])->middleware('can:transfers.create')->name('transfers.create');
            Route::post('transfers', [StockTransferController::class, 'store'])->middleware('can:transfers.create')->name('transfers.store');
            Route::get('transfers/{transfer}', [StockTransferController::class, 'show'])->middleware('can:transfers.view')->name('transfers.show');
            Route::post('transfers/{transfer}/send', [StockTransferController::class, 'send'])->middleware('can:transfers.update')->name('transfers.send');
            Route::post('transfers/{transfer}/receive', [StockTransferController::class, 'receive'])->middleware('can:transfers.receive')->name('transfers.receive');

            // Finance
            Route::get('expenses', [ExpenseController::class, 'index'])->middleware('can:expenses.view')->name('expenses.index');
            Route::get('expenses/create', [ExpenseController::class, 'create'])->middleware('can:expenses.create')->name('expenses.create');
            Route::post('expenses', [ExpenseController::class, 'store'])->middleware('can:expenses.create')->name('expenses.store');
            Route::delete('expenses/{expense}', [ExpenseController::class, 'destroy'])->middleware('can:expenses.delete')->name('expenses.destroy');

            Route::get('incomes', [IncomeController::class, 'index'])->middleware('can:incomes.view')->name('incomes.index');
            Route::get('incomes/create', [IncomeController::class, 'create'])->middleware('can:incomes.create')->name('incomes.create');
            Route::post('incomes', [IncomeController::class, 'store'])->middleware('can:incomes.create')->name('incomes.store');
            Route::delete('incomes/{income}', [IncomeController::class, 'destroy'])->middleware('can:incomes.delete')->name('incomes.destroy');

            // HR
            Route::get('employees', [EmployeeController::class, 'index'])->middleware('can:employees.view')->name('employees.index');
            Route::get('employees/create', [EmployeeController::class, 'create'])->middleware('can:employees.create')->name('employees.create');
            Route::post('employees', [EmployeeController::class, 'store'])->middleware('can:employees.create')->name('employees.store');
            Route::get('employees/{employee}/edit', [EmployeeController::class, 'edit'])->middleware('can:employees.update')->name('employees.edit');
            Route::put('employees/{employee}', [EmployeeController::class, 'update'])->middleware('can:employees.update')->name('employees.update');
            Route::delete('employees/{employee}', [EmployeeController::class, 'destroy'])->middleware('can:employees.delete')->name('employees.destroy');

            Route::get('advances', [AdvanceController::class, 'index'])->middleware('can:advances.view')->name('advances.index');
            Route::get('advances/create', [AdvanceController::class, 'create'])->middleware('can:advances.create')->name('advances.create');
            Route::post('advances', [AdvanceController::class, 'store'])->middleware('can:advances.create')->name('advances.store');

            Route::get('payroll', [PayrollController::class, 'index'])->middleware('can:payroll.view')->name('payroll.index');
            Route::post('payroll/generate', [PayrollController::class, 'generate'])->middleware('can:payroll.create')->name('payroll.generate');
            Route::post('payroll/{payslip}/approve', [PayrollController::class, 'approve'])->middleware('can:payroll.approve')->name('payroll.approve');
            Route::post('payroll/{payslip}/pay', [PayrollController::class, 'pay'])->middleware('can:payroll.update')->name('payroll.pay');
            Route::get('payroll/{payslip}/edit', [PayrollController::class, 'edit'])->middleware('can:payroll.update')->name('payroll.edit');
            Route::put('payroll/{payslip}', [PayrollController::class, 'update'])->middleware('can:payroll.update')->name('payroll.update');

            Route::post('commissions/{commission}/approve', [CommissionController::class, 'approve'])->middleware('can:commissions.approve')->name('commissions.approve');

            // Users
            Route::get('users', [UserController::class, 'index'])->middleware('can:users.view')->name('users.index');
            Route::get('users/create', [UserController::class, 'create'])->middleware('can:users.create')->name('users.create');
            Route::post('users', [UserController::class, 'store'])->middleware('can:users.create')->name('users.store');
            Route::get('users/{user}/edit', [UserController::class, 'edit'])->middleware('can:users.update')->name('users.edit');
            Route::put('users/{user}', [UserController::class, 'update'])->middleware('can:users.update')->name('users.update');
            Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware('can:users.delete')->name('users.destroy');

            // Discount codes
            Route::get('discounts', [DiscountController::class, 'index'])->middleware('can:discounts.view')->name('discounts.index');
            Route::get('discounts/create', [DiscountController::class, 'create'])->middleware('can:discounts.create')->name('discounts.create');
            Route::post('discounts', [DiscountController::class, 'store'])->middleware('can:discounts.create')->name('discounts.store');
            Route::delete('discounts/{discount}', [DiscountController::class, 'destroy'])->middleware('can:discounts.delete')->name('discounts.destroy');

            // Bookings
            Route::get('bookings', [BookingController::class, 'index'])->middleware('can:bookings.view')->name('bookings.index');
            Route::post('bookings/{booking}/status', [BookingController::class, 'updateStatus'])->middleware('can:bookings.update')->name('bookings.status');

            // Accounting periods
            Route::get('accounting', [AccountingController::class, 'index'])->middleware('can:accounting.view')->name('accounting.index');
            Route::post('accounting/close', [AccountingController::class, 'close'])->middleware('can:accounting.close')->name('accounting.close');
            Route::post('accounting/{period}/reopen', [AccountingController::class, 'reopen'])->middleware('can:accounting.reopen')->name('accounting.reopen');

            Route::get('reports', [ReportController::class, 'index'])->middleware('can:reports.view')->name('reports.index');
            Route::get('reports/export', [ReportController::class, 'export'])->middleware('can:reports.view')->name('reports.export');

            Route::get('shifts', [ShiftReportController::class, 'index'])->middleware('can:shifts.view')->name('shifts.index');
            Route::get('audit', [AuditLogController::class, 'index'])->middleware('can:audit.view')->name('audit.index');

            Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
            Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
            Route::get('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

            Route::get('support', [SupportTicketController::class, 'index'])->middleware('can:support.view')->name('support.index');
            Route::get('support/create', [SupportTicketController::class, 'create'])->middleware('can:support.create')->name('support.create');
            Route::post('support', [SupportTicketController::class, 'store'])->middleware('can:support.create')->name('support.store');

            Route::get('branches', [BranchController::class, 'index'])->middleware('can:branches.view')->name('branches.index');
            Route::get('branches/create', [BranchController::class, 'create'])->middleware('can:branches.create')->name('branches.create');
            Route::post('branches', [BranchController::class, 'store'])->middleware('can:branches.create')->name('branches.store');
            Route::get('branches/{branch}/edit', [BranchController::class, 'edit'])->middleware('can:branches.update')->name('branches.edit');
            Route::put('branches/{branch}', [BranchController::class, 'update'])->middleware('can:branches.update')->name('branches.update');
            Route::delete('branches/{branch}', [BranchController::class, 'destroy'])->middleware('can:branches.delete')->name('branches.destroy');

            Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
        });
    });
