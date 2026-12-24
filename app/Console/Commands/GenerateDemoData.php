<?php

namespace App\Console\Commands;

use App\Models\AccountingPeriod;
use App\Models\Advance;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\CommissionRule;
use App\Models\Company;
use App\Models\Customer;
use App\Models\DiscountCode;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Income;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Payslip;
use App\Models\PeriodSnapshot;
use App\Models\PlatformUser;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\Service;
use App\Models\ServiceBundle;
use App\Models\ServiceCategory;
use App\Models\ServiceMaterial;
use App\Models\ServicePrice;
use App\Models\ServiceVehicleClassAvailability;
use App\Models\Shift;
use App\Models\StockBalance;
use App\Models\StockCount;
use App\Models\StockIssue;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\SubscriptionPlan;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleClass;
use App\Models\WalletTransaction;
use App\Notifications\SystemAlert;
use App\Services\Inventory\StockService;
use App\Services\Invoices\InvoiceService;
use App\Services\Shifts\ShiftService;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\PermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * مولّد بيانات تجريبية شامل (4 شركات / 3 سنوات / آلاف الفواتير).
 *
 * المبدأ:
 * - يضبط سياق كل شركة قبل إنشاء بياناتها (عزل تام).
 * - يولّد عمليات مترابطة: فواتير، مدفوعات، ورديات، مخزون، مشتريات،
 *   جرد، صرف، نقل، مصروفات، إيرادات، اشتراكات، رواتب، حجوزات، وإقفالات.
 * - يستخدم بذرة عشوائية ثابتة (--seed) لتكرار نفس البيانات.
 *
 * التشغيل:
 *   php artisan migrate:fresh
 *   php artisan lamaa:generate-demo-data --companies=4 --years=3 --invoices=5000
 */
class GenerateDemoData extends Command
{
    protected $signature = 'lamaa:generate-demo-data
        {--companies=4 : عدد الشركات (حتى 4)}
        {--years=3 : سنوات التاريخ للخلف}
        {--invoices=5000 : إجمالي عدد الفواتير}
        {--seed=2026 : بذرة العشوائية}';

    protected $description = 'توليد بيانات تجريبية شاملة لكل الشركات والفروع والعمليات';

    /** ملفات تعريف الشركات الأربع. */
    protected array $profiles = [
        [
            'slug' => 'alwaha', 'name_ar' => 'مغاسل الواحة', 'name_en' => 'Al Waha Car Wash',
            'city' => 'الرياض', 'phone' => '0114445555', 'vat' => '310111111100003', 'cr' => '1010111111',
            'branches' => [
                ['name' => 'فرع العليا', 'code' => 'OLY', 'prefix' => 'OLY', 'type' => 'branch', 'capacity' => 6],
                ['name' => 'فرع النرجس', 'code' => 'NRJ', 'prefix' => 'NRJ', 'type' => 'branch', 'capacity' => 4],
                ['name' => 'المستودع المركزي', 'code' => 'WH1', 'prefix' => 'WH1', 'type' => 'warehouse', 'capacity' => 0],
            ],
            'factor' => 1.0,
        ],
        [
            'slug' => 'bareeq', 'name_ar' => 'مركز بريق للعناية بالسيارات', 'name_en' => 'Bareeq Auto Care',
            'city' => 'جدة', 'phone' => '0126667777', 'vat' => '310222222200003', 'cr' => '4030222222',
            'branches' => [
                ['name' => 'فرع الروضة', 'code' => 'RWD', 'prefix' => 'RWD', 'type' => 'branch', 'capacity' => 5],
                ['name' => 'مستودع جدة', 'code' => 'WH2', 'prefix' => 'WH2', 'type' => 'warehouse', 'capacity' => 0],
            ],
            'factor' => 1.15,
        ],
        [
            'slug' => 'sahel', 'name_ar' => 'مغاسل الساحل', 'name_en' => 'Sahel Wash',
            'city' => 'الدمام', 'phone' => '0138889999', 'vat' => '310333333300003', 'cr' => '2050333333',
            'branches' => [
                ['name' => 'فرع الشاطئ', 'code' => 'SHT', 'prefix' => 'SHT', 'type' => 'branch', 'capacity' => 4],
                ['name' => 'فرع الفيصلية', 'code' => 'FSL', 'prefix' => 'FSL', 'type' => 'branch', 'capacity' => 3],
                ['name' => 'مستودع الشرقية', 'code' => 'WH3', 'prefix' => 'WH3', 'type' => 'warehouse', 'capacity' => 0],
            ],
            'factor' => 0.9,
        ],
        [
            'slug' => 'autolux', 'name_ar' => 'أوتولوكس للعناية الفائقة', 'name_en' => 'AutoLux Detailing',
            'city' => 'الرياض', 'phone' => '0112223333', 'vat' => '310444444400003', 'cr' => '1010444444',
            'branches' => [
                ['name' => 'فرع الملقا', 'code' => 'MLQ', 'prefix' => 'MLQ', 'type' => 'branch', 'capacity' => 8],
                ['name' => 'فرع حطين', 'code' => 'HTN', 'prefix' => 'HTN', 'type' => 'branch', 'capacity' => 6],
                ['name' => 'مستودع الرياض', 'code' => 'WH4', 'prefix' => 'WH4', 'type' => 'warehouse', 'capacity' => 0],
            ],
            'factor' => 1.4,
        ],
    ];

    public function handle(): int
    {
        if (Permission::query()->count() === 0) {
            $this->call('db:seed', ['--class' => PermissionSeeder::class]);
        }

        $this->createPlatformUsers();

        $profiles = array_slice($this->profiles, 0, max(1, min(4, (int) $this->option('companies'))));
        $totalInvoices = (int) $this->option('invoices');
        $years = max(1, (int) $this->option('years'));
        $seed = (int) $this->option('seed');
        $perCompany = intdiv($totalInvoices, count($profiles));

        $startedAt = microtime(true);
        $this->info('توليد البيانات لـ '.count($profiles)." شركات، {$years} سنوات، ~{$totalInvoices} فاتورة...");

        foreach ($profiles as $index => $profile) {
            // أول شركة تأخذ الباقي حتى يكون المجموع دقيقًا.
            $target = $perCompany + ($index === 0 ? $totalInvoices - ($perCompany * count($profiles)) : 0);

            $this->info("→ {$profile['name_ar']} (هدف {$target} فاتورة)");
            $this->generateCompany($profile, $target, $years, $seed + $index);
        }

        app(TenantContext::class)->forget();

        $this->info('اكتمل التوليد في '.round(microtime(true) - $startedAt, 1).' ثانية.');
        $this->info('شغّل التحقق: php artisan lamaa:audit-tenancy');

        return self::SUCCESS;
    }

    /** إنشاء حسابي المنصة (مالك + دعم) لضمان الوصول إلى /platform. */
    protected function createPlatformUsers(): void
    {
        PlatformUser::updateOrCreate(['email' => 'admin@lamaa.sa'], [
            'name' => 'مالك المنصة', 'password' => 'password', 'is_super' => true, 'is_active' => true,
        ]);
        PlatformUser::updateOrCreate(['email' => 'support@lamaa.sa'], [
            'name' => 'فريق الدعم الفني', 'password' => 'password', 'is_super' => false,
            'permissions' => ['companies.view', 'companies.impersonate', 'support.view'], 'is_active' => true,
        ]);
    }

    protected function generateCompany(array $profile, int $invoiceTarget, int $years, int $seed): void
    {
        mt_srand($seed);

        $company = Company::updateOrCreate(['slug' => $profile['slug']], [
            'name_ar' => $profile['name_ar'],
            'name_en' => $profile['name_en'],
            'vat_number' => $profile['vat'],
            'cr_number' => $profile['cr'],
            'city' => $profile['city'],
            'phone' => $profile['phone'],
            'currency' => 'SAR',
            'vat_rate' => 15,
            'status' => 'active',
        ]);

        $this->activate($company);
        $this->createRoles($company);

        [$branches, $warehouse] = $this->createBranches($company, $profile['branches']);
        $users = $this->createUsers($company, $branches, $profile['slug']);
        $classes = $this->createVehicleClasses($company);
        $services = $this->createCatalog($company, $classes, (float) $profile['factor']);
        $items = $this->createInventory($company, $branches, $warehouse);
        $this->createRecipes($company, $services, $items);
        $customers = $this->createCustomers($company, $classes);
        $plans = $this->createSubscriptionPlans($company, $services);
        $employees = $this->createEmployees($company, $branches, $users, $services);
        $this->createSuppliers($company);
        $this->createDiscounts($company);

        $start = Carbon::now()->subYears($years)->startOfMonth();

        $this->generateInvoices($company, $branches, $classes, $services, $items, $customers, $plans, $employees, $users, $start, $invoiceTarget);
        $this->generatePurchases($company, $branches, $items, $start);
        $this->generateStockIssues($company, $branches, $items, $employees, $users, $start);
        $this->generateStockCounts($company, $branches, $items, $users, $start);
        $this->generateTransfers($company, $branches, $warehouse, $items, $users, $start);
        $this->generateExpenses($company, $branches, $start);
        $this->generateIncomes($company, $branches, $start);
        $this->generatePayroll($company, $employees, $years);
        $this->generateBookings($company, $branches, $customers, $services, $start);
        $this->createAuditSamples($company, $users);
        $this->closeAccountingPeriods($company, $start, $users['owner']);
        $this->sendSampleNotifications($company, $users['owner']);
    }

    /** تثبيت سياق الشركة (Tenant + Team) قبل أي كتابة. */
    protected function activate(Company $company): void
    {
        app(TenantContext::class)->set($company->id);
        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** إنشاء أدوار الشركة وتوزيع الصلاحيات. */
    protected function createRoles(Company $company): void
    {
        foreach (config('lamaa.roles') as $name => $permissions) {
            $role = Role::query()->firstOrCreate([
                'name' => $name, 'guard_name' => 'web', 'company_id' => $company->id,
            ]);

            $role->syncPermissions($permissions === ['*'] ? Permission::all() : $permissions);
        }
    }

    /** @return array{0: array<int, Branch>, 1: ?Branch} */
    protected function createBranches(Company $company, array $defs): array
    {
        $branches = [];
        $warehouse = null;

        foreach ($defs as $def) {
            $branch = Branch::updateOrCreate(['company_id' => $company->id, 'code' => $def['code']], [
                'name' => $def['name'],
                'type' => $def['type'],
                'capacity' => $def['capacity'],
                'invoice_prefix' => $def['prefix'],
                'is_active' => true,
                'working_hours' => ['sat' => ['open' => '09:00', 'close' => '23:00']],
            ]);

            if ($def['type'] === 'warehouse') {
                $warehouse = $branch;
            } else {
                $branches[] = $branch;
            }
        }

        return [$branches, $warehouse];
    }

    /** @return array<string, User> */
    protected function createUsers(Company $company, array $branches, string $slug): array
    {
        $users = [];
        $accounts = [
            'owner' => ['مالك الشركة', 'owner@'.$slug.'.sa', 'owner', 30, true],
            'branch_manager' => ['مدير الفرع', 'manager@'.$slug.'.sa', 'branch_manager', 15, false],
            'cashier' => ['كاشير الفرع', 'cashier@'.$slug.'.sa', 'cashier', 5, false],
            'accountant' => ['المحاسب', 'accountant@'.$slug.'.sa', 'accountant', 0, true],
            'storekeeper' => ['أمين المخزن', 'storekeeper@'.$slug.'.sa', 'storekeeper', 0, true],
        ];

        foreach ($accounts as $key => [$name, $email, $role, $maxDiscount, $allBranches]) {
            $user = User::updateOrCreate(['company_id' => $company->id, 'email' => $email], [
                'name' => $name,
                'password' => 'password',
                'job_title' => $name,
                'all_branches' => $allBranches,
                'max_discount_percent' => $maxDiscount,
                'is_active' => true,
                'default_branch_id' => $branches[0]->id,
            ]);

            $user->syncRoles([$role]);
            $user->branches()->sync($allBranches ? [] : [$branches[0]->id]);
            $users[$key] = $user;
        }

        return $users;
    }

    protected function createVehicleClasses(Company $company): array
    {
        $defs = [
            ['سيدان', 'Sedan', 1], ['SUV', 'SUV', 2], ['بيك آب', 'Pickup', 3],
            ['شاحنة', 'Truck', 4], ['فارهة', 'Luxury', 5], ['دراجة نارية', 'Motorcycle', 6],
        ];

        $classes = [];
        foreach ($defs as [$ar, $en, $order]) {
            $classes[$ar] = VehicleClass::updateOrCreate(
                ['company_id' => $company->id, 'name_ar' => $ar],
                ['name_en' => $en, 'sort_order' => $order]
            );
        }

        return $classes;
    }

    /** @return array<string, Service> */
    protected function createCatalog(Company $company, array $classes, float $factor): array
    {
        $categoryNames = ['غسيل خارجي', 'غسيل داخلي', 'تلميع', 'حماية ولمعان'];
        $categories = [];
        foreach ($categoryNames as $i => $name) {
            $categories[$name] = ServiceCategory::updateOrCreate(
                ['company_id' => $company->id, 'name_ar' => $name],
                ['sort_order' => $i + 1]
            );
        }

        $multipliers = ['سيدان' => 1.0, 'SUV' => 1.4, 'بيك آب' => 1.7, 'شاحنة' => 2.0, 'فارهة' => 1.8, 'دراجة نارية' => 0.4];
        $defs = [
            ['غسيل خارجي سريع', 'غسيل خارجي', 20, 35],
            ['غسيل داخلي وخارجي', 'غسيل خارجي', 40, 60],
            ['غسيل بخار', 'غسيل خارجي', 45, 55],
            ['تنظيف محرك', 'غسيل خارجي', 30, 80],
            ['تلميع إطارات', 'تلميع', 15, 15],
            ['تعطير داخلي', 'غسيل داخلي', 10, 20],
            ['حماية نانو شمعية', 'حماية ولمعان', 60, 150],
            ['تلميع ساطع', 'حماية ولمعان', 90, 250],
        ];

        $services = [];
        foreach ($defs as [$name, $cat, $duration, $base]) {
            $service = Service::updateOrCreate(
                ['company_id' => $company->id, 'name_ar' => $name],
                [
                    'category_id' => $categories[$cat]->id,
                    'type' => 'service',
                    'duration_minutes' => $duration,
                    'is_active' => true,
                    'show_online' => true,
                ]
            );

            $service->prices()->delete();
            foreach ($classes as $className => $class) {
                ServicePrice::create([
                    'service_id' => $service->id,
                    'vehicle_class_id' => $class->id,
                    'branch_id' => null,
                    'price' => round($base * $multipliers[$className] * $factor, 2),
                ]);
            }

            // بعض الخدمات غير مناسبة للدراجات.
            if (in_array($name, ['تلميع ساطع', 'حماية نانو شمعية'], true)) {
                ServiceVehicleClassAvailability::updateOrCreate(
                    ['service_id' => $service->id, 'vehicle_class_id' => $classes['دراجة نارية']->id],
                    ['is_available' => false]
                );
            }

            $services[$name] = $service;
        }

        // باقات.
        $vip = ServiceBundle::updateOrCreate(['company_id' => $company->id, 'name_ar' => 'باقة VIP'], ['price' => round(120 * $factor, 2), 'is_active' => true]);
        $vip->services()->sync([
            $services['غسيل داخلي وخارجي']->id => ['quantity' => 1],
            $services['تلميع إطارات']->id => ['quantity' => 1],
            $services['حماية نانو شمعية']->id => ['quantity' => 1],
        ]);

        $quick = ServiceBundle::updateOrCreate(['company_id' => $company->id, 'name_ar' => 'باقة سريعة'], ['price' => round(70 * $factor, 2), 'is_active' => true]);
        $quick->services()->sync([
            $services['غسيل خارجي سريع']->id => ['quantity' => 1],
            $services['تعطير داخلي']->id => ['quantity' => 1],
        ]);

        return $services;
    }

    /** @return array<string, Item> keyed by code */
    protected function createInventory(Company $company, array $branches, ?Branch $warehouse): array
    {
        $units = [];
        foreach (['لتر' => 'L', 'حبة' => 'PCS', 'كرتون' => 'CTN'] as $name => $code) {
            $units[$name] = Unit::updateOrCreate(['company_id' => $company->id, 'name' => $name], ['code' => $code]);
        }

        $cats = [];
        foreach (['مواد كيميائية', 'عُهد وأدوات', 'منتجات تجزئة'] as $name) {
            $cats[$name] = ItemCategory::updateOrCreate(['company_id' => $company->id, 'name' => $name]);
        }

        $defs = [
            ['CHM-001', 'شامبو سيارات مركّز', 'main', 'مواد كيميائية', 'لتر', 18, 0, true],
            ['PLS-001', 'ملمع إطارات', 'main', 'مواد كيميائية', 'لتر', 25, 0, false],
            ['GLS-001', 'منظف زجاج', 'main', 'مواد كيميائية', 'لتر', 12, 0, false],
            ['WAX-001', 'شمع نانو', 'main', 'مواد كيميائية', 'لتر', 40, 0, false],
            ['TWL-001', 'مناشف مايكروفايبر', 'simple', 'عُهد وأدوات', 'حبة', 4, 0, false],
            ['SPG-001', 'إسفنج غسيل', 'simple', 'عُهد وأدوات', 'حبة', 2, 0, false],
            ['AIR-001', 'معطر جو فاخر', 'retail', 'منتجات تجزئة', 'حبة', 12, 25, false],
            ['DSH-001', 'ملمع داشبورد', 'retail', 'منتجات تجزئة', 'حبة', 10, 20, false],
        ];

        $items = [];
        foreach ($defs as [$code, $name, $class, $cat, $unit, $cost, $sale, $diluted]) {
            $item = Item::updateOrCreate(['company_id' => $company->id, 'code' => $code], [
                'name_ar' => $name,
                'item_class' => $class,
                'category_id' => $cats[$cat]->id,
                'unit_id' => $units[$unit]->id,
                'min_stock' => $class === 'retail' ? 10 : 5,
                'reorder_qty' => 30,
                'is_diluted' => $diluted,
                'dilution_water_parts' => $diluted ? 5 : 0,
                'cost_price' => $cost,
                'sale_price' => $sale,
                'is_active' => true,
            ]);

            $items[$code] = $item;
        }

        // أرصدة افتتاحية لكل موقع.
        $locations = array_merge($branches, $warehouse ? [$warehouse] : []);
        foreach ($locations as $location) {
            foreach ($items as $item) {
                $qty = $item->item_class === 'retail' ? mt_rand(40, 120) : ($item->item_class === 'simple' ? mt_rand(120, 400) : mt_rand(60, 200));
                $balance = StockBalance::updateOrCreate(
                    ['branch_id' => $location->id, 'item_id' => $item->id],
                    ['company_id' => $company->id, 'quantity' => $qty, 'avg_cost' => $item->cost_price]
                );

                StockMovement::create([
                    'company_id' => $company->id,
                    'branch_id' => $location->id,
                    'item_id' => $item->id,
                    'type' => 'opening',
                    'quantity' => $qty,
                    'unit_cost' => $item->cost_price,
                    'total_cost' => $qty * $item->cost_price,
                    'balance_after' => $qty,
                    'notes' => 'رصيد افتتاحي',
                    'occurred_at' => now()->subYears(3)->startOfMonth(),
                ]);
            }
        }

        return $items;
    }

    /** @return array<int, Customer> */
    /** وصفة المواد لكل خدمة (تُستخدم في التكلفة التقديرية). */
    protected function createRecipes(Company $company, array $services, array $items): void
    {
        $recipes = [
            ['غسيل داخلي وخارجي', 'CHM-001', 0.05],
            ['غسيل داخلي وخارجي', 'PLS-001', 0.02],
            ['غسيل خارجي سريع', 'CHM-001', 0.03],
            ['تلميع ساطع', 'PLS-001', 0.05],
            ['حماية نانو شمعية', 'WAX-001', 0.03],
        ];

        foreach ($recipes as [$serviceName, $itemCode, $qty]) {
            if (! isset($services[$serviceName], $items[$itemCode])) {
                continue;
            }

            ServiceMaterial::updateOrCreate(
                ['service_id' => $services[$serviceName]->id, 'item_id' => $items[$itemCode]->id, 'vehicle_class_id' => null],
                ['quantity' => $qty]
            );
        }
    }

    protected function createCustomers(Company $company, array $classes): array
    {
        $first = ['فهد', 'سلطان', 'عبدالله', 'خالد', 'محمد', 'نورة', 'سارة', 'ريم', 'لمى', 'هند', 'أحمد', 'ياسر'];
        $last = ['السالم', 'العتيبي', 'القحطاني', 'الشهري', 'الغامدي', 'الحربي', 'المطيري', 'الدوسري', 'الزهراني'];
        $classList = array_values($classes);

        $customers = [];
        $count = 70;

        for ($i = 0; $i < $count; $i++) {
            $name = $first[array_rand($first)].' '.$last[array_rand($last)];
            $phone = '05'.str_pad((string) mt_rand(10000000, 99999999), 8, '0', STR_PAD_LEFT);

            $customer = Customer::updateOrCreate(['company_id' => $company->id, 'phone' => $phone], [
                'name' => $name,
                'email' => null,
                'source' => ['pos', 'booking', 'app'][array_rand(['pos', 'booking', 'app'])],
                'wallet_balance' => 0,
                'loyalty_points' => 0,
            ]);

            // شحن محفظة لبعض العملاء لتجربة الدفع بالمحفظة.
            if (mt_rand(1, 100) <= 30) {
                $amount = mt_rand(100, 800);
                $customer->update(['wallet_balance' => $amount]);
                WalletTransaction::create([
                    'company_id' => $company->id,
                    'customer_id' => $customer->id,
                    'type' => 'credit',
                    'amount' => $amount,
                    'balance_after' => $amount,
                    'notes' => 'شحن افتتاحي',
                ]);
            }

            $vehicles = mt_rand(1, 2);
            for ($v = 0; $v < $vehicles; $v++) {
                Vehicle::updateOrCreate(
                    ['company_id' => $company->id, 'plate_number' => strtoupper(Str::random(3)).'-'.mt_rand(1000, 9999)],
                    [
                        'customer_id' => $customer->id,
                        'vehicle_class_id' => $classList[array_rand($classList)]->id,
                        'make' => ['تويوتا', 'هيونداي', 'نيسان', 'مرسيدس', 'لكزس', 'فورد'][array_rand([0, 1, 2, 3, 4, 5])],
                        'model' => 'موديل '.mt_rand(2015, 2026),
                        'color' => ['أبيض', 'أسود', 'فضي', 'رمادي'][array_rand([0, 1, 2, 3])],
                    ]
                );
            }

            $customers[] = $customer->refresh();
        }

        return $customers;
    }

    /** @return array<int, SubscriptionPlan> */
    protected function createSubscriptionPlans(Company $company, array $services): array
    {
        $defs = [
            ['باقة الفضية', 5, 150, 60],
            ['باقة الذهبية', 10, 250, 90],
        ];

        $plans = [];
        foreach ($defs as [$name, $visits, $price, $days]) {
            $plan = SubscriptionPlan::updateOrCreate(['company_id' => $company->id, 'name' => $name], [
                'price' => $price,
                'visits_count' => $visits,
                'validity_days' => $days,
                'is_active' => true,
            ]);

            $plan->services()->sync([$services['غسيل داخلي وخارجي']->id]);
            $plans[] = $plan;
        }

        return $plans;
    }

    /** @return array<int, Employee> */
    protected function createEmployees(Company $company, array $branches, array $users, array $services): array
    {
        $defs = [
            ['فني غسيل', 3200], ['فني غسيل', 3200], ['فني تلميع', 3800],
            ['فني تلميع', 3800], ['مشرف فرع', 5000], ['فني غسيل', 3200],
        ];

        $employees = [];
        foreach ($defs as $i => [$job, $salary]) {
            $branch = $branches[$i % count($branches)];
            $employees[] = Employee::updateOrCreate(
                ['company_id' => $company->id, 'name' => 'موظف '.($i + 1).' - '.$company->name_ar],
                [
                    'branch_id' => $branch->id,
                    'job_title' => $job,
                    'salary_type' => 'monthly',
                    'salary_amount' => $salary,
                    'hire_date' => now()->subYears(3)->toDateString(),
                    'iqama_expiry' => now()->addDays(mt_rand(10, 300))->toDateString(),
                    'is_active' => true,
                ]
            );
        }

        // قواعد عمولة لخدمتين.
        CommissionRule::updateOrCreate(
            ['company_id' => $company->id, 'service_id' => $services['غسيل داخلي وخارجي']->id],
            ['type' => 'fixed', 'value' => 5, 'is_active' => true]
        );
        CommissionRule::updateOrCreate(
            ['company_id' => $company->id, 'service_id' => $services['تلميع ساطع']->id],
            ['type' => 'fixed', 'value' => 20, 'is_active' => true]
        );

        return $employees;
    }

    protected function createSuppliers(Company $company): void
    {
        foreach (['شركة مواد الغسيل', 'مؤسسة التوريدات الحديثة', 'مورد العُهد والأدوات'] as $i => $name) {
            Supplier::updateOrCreate(['company_id' => $company->id, 'name' => $name], [
                'phone' => '01'.mt_rand(10000000, 99999999),
                'vat_number' => '3'.mt_rand(10000000000000, 99999999999999),
            ]);
        }
    }

    protected function createDiscounts(Company $company): void
    {
        foreach ([['WELCOME5', 5], ['CARE10', 10], ['VIP15', 15]] as [$code, $value]) {
            DiscountCode::updateOrCreate(['company_id' => $company->id, 'code' => $code], [
                'type' => 'percent',
                'value' => $value,
                'min_order' => 50,
                'max_uses' => 1000,
                'expires_at' => now()->addYear()->toDateString(),
                'is_active' => true,
            ]);
        }
    }

    /** توليد الفواتير والورديات والمدفوعات على مدى السنوات. */
    protected function generateInvoices(
        Company $company,
        array $branches,
        array $classes,
        array $services,
        array $items,
        array $customers,
        array $plans,
        array $employees,
        array $users,
        Carbon $start,
        int $target,
    ): void {
        $serviceList = array_values($services);
        $classList = array_values($classes);
        $customers = array_values($customers);
        $retail = array_values(array_filter($items, fn (Item $i) => $i->item_class === 'retail'));
        $cashiers = [$users['cashier'], $users['branch_manager'], $users['owner']];
        $employeesList = array_values($employees);
        $end = Carbon::now()->subDay()->endOfDay();

        $perBranch = intdiv($target, max(1, count($branches)));
        $invoiceService = app(InvoiceService::class);
        $shifts = [];
        $created = 0;

        foreach ($branches as $branchIndex => $branch) {
            $branchTarget = $perBranch + ($branchIndex === 0 ? $target - ($perBranch * count($branches)) : 0);

            // توليد أوقات عشوائية ثم ترتيبها زمنيًا.
            $dates = [];
            for ($i = 0; $i < $branchTarget; $i++) {
                $ts = mt_rand($start->timestamp, $end->timestamp);
                $dates[] = Carbon::createFromTimestamp($ts);
            }
            sort($dates);

            foreach ($dates as $issuedAt) {
                $issuedAt = $issuedAt->copy()->setTime(mt_rand(9, 21), mt_rand(0, 59));
                $day = $issuedAt->toDateString();

                if (! isset($shifts[$branch->id][$day])) {
                    $shiftUser = $users['cashier'];
                    $shifts[$branch->id][$day] = Shift::create([
                        'company_id' => $company->id,
                        'branch_id' => $branch->id,
                        'user_id' => $shiftUser->id,
                        'starts_at' => $issuedAt->copy()->setTime(9, 0),
                        'status' => 'open',
                        'opening_cash' => mt_rand(200, 500),
                    ]);
                }

                $shift = $shifts[$branch->id][$day];
                $class = $classList[array_rand($classList)];
                $cashier = $cashiers[array_rand($cashiers)];
                $customer = mt_rand(1, 100) <= 70 ? $customers[array_rand($customers)] : null;
                $vehicle = $customer?->vehicles()->first();

                $lineItems = [];
                $serviceCount = mt_rand(1, 3);
                $usedServices = [];

                for ($s = 0; $s < $serviceCount; $s++) {
                    $service = $serviceList[array_rand($serviceList)];
                    if (isset($usedServices[$service->id])) {
                        continue;
                    }
                    $usedServices[$service->id] = true;

                    if (! $service->isAvailableFor($class->id)) {
                        continue;
                    }

                    $price = $service->priceFor($class->id, $branch->id);
                    if ($price <= 0) {
                        continue;
                    }

                    $lineItems[] = [
                        'kind' => 'service',
                        'service_id' => $service->id,
                        'name_snapshot' => $service->name_ar,
                        'quantity' => 1,
                        'unit_price' => $price,
                        'cost' => $service->estimatedCostFor($class->id, $branch->id),
                        'assigned_employee_id' => $employeesList[array_rand($employeesList)]->id,
                    ];
                }

                if ($lineItems === []) {
                    $service = $serviceList[0];
                    $lineItems[] = [
                        'kind' => 'service',
                        'service_id' => $service->id,
                        'name_snapshot' => $service->name_ar,
                        'quantity' => 1,
                        'unit_price' => $service->priceFor($class->id, $branch->id) ?: 35,
                        'cost' => 0,
                        'assigned_employee_id' => $employeesList[array_rand($employeesList)]->id,
                    ];
                }

                // منتج تجزئة أحيانًا.
                if ($retail !== [] && mt_rand(1, 100) <= 20) {
                    $product = $retail[array_rand($retail)];
                    $lineItems[] = [
                        'kind' => 'product',
                        'item_id' => $product->id,
                        'name_snapshot' => $product->name_ar,
                        'quantity' => 1,
                        'unit_price' => $product->sale_price,
                        'cost' => $product->cost_price,
                    ];
                }

                // بيع اشتراك أحيانًا لعميل مسجّل.
                if ($customer && mt_rand(1, 100) <= 4) {
                    $plan = $plans[array_rand($plans)];
                    $lineItems[] = [
                        'kind' => 'subscription_sale',
                        'plan_id' => $plan->id,
                        'name_snapshot' => 'اشتراك: '.$plan->name,
                        'quantity' => 1,
                        'unit_price' => (float) $plan->price,
                        'cost' => 0,
                    ];
                }

                $subtotal = round(array_sum(array_map(fn ($l) => $l['unit_price'] * $l['quantity'], $lineItems)), 2);

                // خصم أحيانًا (ضمن سقف الكاشير).
                $discountType = null;
                $discountValue = 0.0;
                if (mt_rand(1, 100) <= 12) {
                    $percent = [5, 10, 15][array_rand([5, 10, 15])];
                    if ($percent <= (float) $cashier->max_discount_percent) {
                        $discountType = 'percent';
                        $discountValue = $percent;
                    }
                }

                $discountAmount = $discountType === 'percent' ? round($subtotal * $discountValue / 100, 2) : 0;
                $net = round($subtotal - $discountAmount, 2);
                $vat = round($net * (float) $company->vat_rate / 100, 2);
                $total = round($net + $vat, 2);

                // تحديد طريقة الدفع.
                $payments = [];
                $roll = mt_rand(1, 100);
                if ($roll <= 45) {
                    $payments[] = ['method' => 'cash', 'amount' => (float) (ceil($total / 5) * 5)];
                } elseif ($roll <= 85) {
                    $payments[] = ['method' => 'pos_card', 'amount' => $total];
                } elseif ($customer && (float) $customer->wallet_balance >= $total) {
                    $payments[] = ['method' => 'wallet', 'amount' => $total];
                } elseif ($total > 20 && mt_rand(1, 100) <= 30) {
                    $cashPart = round($total / 2, 2);
                    $payments[] = ['method' => 'cash', 'amount' => $cashPart];
                    $payments[] = ['method' => 'pos_card', 'amount' => round($total - $cashPart, 2)];
                } else {
                    $payments[] = ['method' => 'pos_card', 'amount' => $total];
                }

                try {
                    $invoiceService->createSale([
                        'customer_id' => $customer?->id,
                        'vehicle_id' => $vehicle?->id,
                        'shift_id' => $shift->id,
                        'items' => $lineItems,
                        'discount_type' => $discountType,
                        'discount_value' => $discountValue,
                        'payments' => $payments,
                        'issued_at' => $issuedAt,
                    ], $company, $branch, $cashier);

                    $created++;
                } catch (\Throwable $e) {
                    // نتجاوز أي فاتورة غير صالحة (نقص مخزون/اشتراك...) لضمان اكتمال التوليد.
                }
            }
        }

        // إغلاق الورديات ومطابقة النقدية.
        foreach ($shifts as $branchShifts) {
            foreach ($branchShifts as $shift) {
                $expected = app(ShiftService::class)->expectedCash($shift);
                $declared = round($expected + mt_rand(-4, 4), 2);
                $shift->update([
                    'status' => 'closed',
                    'ends_at' => $shift->starts_at->copy()->setTime(23, 0),
                    'closing_cash_declared' => $declared,
                    'expected_cash' => $expected,
                    'difference' => round($declared - $expected, 2),
                ]);
            }
        }

        // إلغاء نسبة صغيرة عبر إشعارات دائنة.
        $cancelTarget = max(2, (int) floor($created * 0.01));
        $toCancel = Invoice::query()
            ->where('type', 'sale')
            ->where('status', 'paid')
            ->whereDate('issued_at', '>=', $start->toDateString())
            ->inRandomOrder()
            ->limit($cancelTarget)
            ->get();

        foreach ($toCancel as $invoice) {
            try {
                app(InvoiceService::class)->cancel($invoice, 'إلغاء تجريبي لأغراض العرض', $users['owner']);
            } catch (\Throwable $e) {
                // تجاهل
            }
        }

        $this->line("   فواتير: {$created} / هدف {$target}");
    }

    protected function generatePurchases(Company $company, array $branches, array $items, Carbon $start): void
    {
        $suppliers = Supplier::query()->pluck('id')->all();
        $itemList = array_values($items);
        $count = max(20, (int) (Service::query()->count() * 6));

        for ($i = 0; $i < $count; $i++) {
            $branch = $branches[array_rand($branches)];
            $date = Carbon::createFromTimestamp(mt_rand($start->timestamp, Carbon::now()->subDay()->timestamp));

            $invoice = PurchaseInvoice::create([
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'supplier_id' => $suppliers[array_rand($suppliers)] ?? null,
                'number' => 'PUR-'.strtoupper($company->slug).'-'.$date->year.'-'.str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                'date' => $date->toDateString(),
                'subtotal' => 0, 'vat_amount' => 0, 'total' => 0,
                'status' => 'draft',
            ]);

            $subtotal = 0;
            $rows = mt_rand(1, 3);
            $picked = [];

            for ($r = 0; $r < $rows; $r++) {
                $item = $itemList[array_rand($itemList)];
                if (isset($picked[$item->id])) {
                    continue;
                }
                $picked[$item->id] = true;

                $qty = mt_rand(5, 40);
                $unitCost = round((float) $item->cost_price * (mt_rand(90, 115) / 100), 2);
                $lineTotal = round($qty * $unitCost, 2);
                $subtotal += $lineTotal;

                PurchaseInvoiceItem::create([
                    'purchase_invoice_id' => $invoice->id,
                    'item_id' => $item->id,
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'subtotal' => $lineTotal,
                ]);

                app(StockService::class)->receive(
                    $branch, $item, $qty, 'purchase', $unitCost, $invoice, null,
                    ['notes' => 'فاتورة شراء '.$invoice->number, 'occurred_at' => $date]
                );
            }

            $vat = round($subtotal * 0.15, 2);
            $invoice->update([
                'subtotal' => $subtotal,
                'vat_amount' => $vat,
                'total' => round($subtotal + $vat, 2),
                'status' => 'posted',
            ]);
        }
    }

    protected function generateStockIssues(Company $company, array $branches, array $items, array $employees, array $users, Carbon $start): void
    {
        $main = array_values(array_filter($items, fn (Item $i) => $i->item_class !== 'retail'));
        $count = 250;

        for ($i = 0; $i < $count; $i++) {
            $branch = $branches[array_rand($branches)];
            $item = $main[array_rand($main)];
            $employee = $employees[array_rand($employees)];
            $date = Carbon::createFromTimestamp(mt_rand($start->timestamp, Carbon::now()->subDay()->timestamp));
            $type = mt_rand(1, 100) <= 15 ? 'waste' : 'operational';
            $qty = $item->item_class === 'simple' ? mt_rand(1, 8) : mt_rand(1, 3);

            try {
                $issue = StockIssue::create([
                    'company_id' => $company->id,
                    'branch_id' => $branch->id,
                    'item_id' => $item->id,
                    'quantity' => $qty,
                    'issue_type' => $type,
                    'receiver_employee_id' => $employee->id,
                    'reason' => $type === 'waste' ? 'تلف/هالك تجريبي' : 'صرف تشغيلي',
                    'issued_by' => $users['storekeeper']->id,
                    'issued_at' => $date,
                ]);

                app(StockService::class)->issue($branch, $item, $qty, $type === 'waste' ? 'wastage' : 'issue_operational', $issue, $users['storekeeper'], ['occurred_at' => $date]);
            } catch (\Throwable $e) {
                // تجاهل نقص الرصيد
            }
        }
    }

    protected function generateStockCounts(Company $company, array $branches, array $items, array $users, Carbon $start): void
    {
        $main = array_values(array_filter($items, fn (Item $i) => $i->item_class !== 'retail'));

        for ($m = 0; $m < 6; $m++) {
            $branch = $branches[array_rand($branches)];
            $date = Carbon::now()->subMonths($m + 1)->endOfMonth();

            $count = StockCount::create([
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'type' => 'monthly',
                'count_date' => $date->toDateString(),
                'status' => 'posted',
                'counted_by' => $users['storekeeper']->id,
                'approved_by' => $users['owner']->id,
            ]);

            foreach ($main as $item) {
                $balance = StockBalance::query()->where('branch_id', $branch->id)->where('item_id', $item->id)->first();
                if (! $balance) {
                    continue;
                }

                $expected = (float) $balance->quantity;
                $counted = round($expected * (mt_rand(90, 99) / 100), 3);
                $diff = round($counted - $expected, 3);
                $unitCost = (float) ($balance->avg_cost ?: $item->cost_price);

                $count->items()->create([
                    'item_id' => $item->id,
                    'expected_qty' => $expected,
                    'counted_qty' => $counted,
                    'diff_qty' => $diff,
                    'unit_cost' => $unitCost,
                    'diff_value' => round($diff * $unitCost, 4),
                ]);

                if ($diff < 0) {
                    try {
                        app(StockService::class)->issue($branch, $item, abs($diff), 'count_consumption', $count, $users['storekeeper'], ['unit_cost' => $unitCost, 'occurred_at' => $date]);
                    } catch (\Throwable $e) {
                    }
                }
            }
        }
    }

    protected function generateTransfers(Company $company, array $branches, ?Branch $warehouse, array $items, array $users, Carbon $start): void
    {
        if (! $warehouse || $branches === []) {
            return;
        }

        $itemList = array_values($items);

        for ($i = 0; $i < 25; $i++) {
            $to = $branches[array_rand($branches)];
            $date = Carbon::createFromTimestamp(mt_rand($start->timestamp, Carbon::now()->subDay()->timestamp));

            $transfer = StockTransfer::create([
                'company_id' => $company->id,
                'from_branch_id' => $warehouse->id,
                'to_branch_id' => $to->id,
                'transfer_number' => 'TRF-'.strtoupper($company->slug).'-'.str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                'status' => 'draft',
                'created_by' => $users['storekeeper']->id,
                'sent_at' => $date,
                'received_at' => $date->copy()->addHours(3),
            ]);

            $rows = mt_rand(1, 3);
            $picked = [];

            for ($r = 0; $r < $rows; $r++) {
                $item = $itemList[array_rand($itemList)];
                if (isset($picked[$item->id])) {
                    continue;
                }
                $picked[$item->id] = true;
                $qty = mt_rand(1, 15);

                StockTransferItem::create([
                    'stock_transfer_id' => $transfer->id,
                    'item_id' => $item->id,
                    'quantity' => $qty,
                ]);

                try {
                    app(StockService::class)->issue($warehouse, $item, $qty, 'transfer_out', $transfer, $users['storekeeper'], ['occurred_at' => $date]);
                    app(StockService::class)->receive($to, $item, $qty, 'transfer_in', (float) $item->cost_price, $transfer, $users['storekeeper'], ['occurred_at' => $date->copy()->addHours(3)]);
                } catch (\Throwable $e) {
                }
            }

            $transfer->update(['status' => 'received']);
        }
    }

    protected function generateExpenses(Company $company, array $branches, Carbon $start): void
    {
        $categoryIds = ExpenseCategory::query()->pluck('id')->all();
        if ($categoryIds === []) {
            foreach (['إيجار', 'كهرباء ومياه', 'صيانة معدات', 'إكراميات', 'نقل', 'ضيافة'] as $name) {
                $categoryIds[] = ExpenseCategory::create(['company_id' => $company->id, 'name' => $name])->id;
            }
        }

        for ($i = 0; $i < 220; $i++) {
            $date = Carbon::createFromTimestamp(mt_rand($start->timestamp, Carbon::now()->subDay()->timestamp));
            $amount = mt_rand(100, 5000);

            Expense::create([
                'company_id' => $company->id,
                'branch_id' => $branches[array_rand($branches)]->id,
                'category_id' => $categoryIds[array_rand($categoryIds)],
                'expense_date' => $date->toDateString(),
                'voucher_no' => 'EXP-'.strtoupper($company->slug).'-'.$date->year.'-'.str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                'description' => 'مصروف تشغيلي تجريبي',
                'amount' => $amount,
                'paid_amount' => $amount,
                'status' => 'paid',
            ]);
        }
    }

    protected function generateIncomes(Company $company, array $branches, Carbon $start): void
    {
        for ($i = 0; $i < 20; $i++) {
            $date = Carbon::createFromTimestamp(mt_rand($start->timestamp, Carbon::now()->subDay()->timestamp));
            $amount = mt_rand(500, 4000);

            Income::create([
                'company_id' => $company->id,
                'branch_id' => $branches[array_rand($branches)]->id,
                'income_date' => $date->toDateString(),
                'voucher_no' => 'INC-'.strtoupper($company->slug).'-'.$date->year.'-'.str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                'category' => 'عقود وتأجير',
                'description' => 'إيراد متنوع تجريبي',
                'amount' => $amount,
            ]);
        }
    }

    protected function generatePayroll(Company $company, array $employees, int $years): void
    {
        $months = min(12, $years * 12);

        foreach ($employees as $employee) {
            for ($m = 1; $m <= $months; $m++) {
                $start = Carbon::now()->subMonths($m)->startOfMonth();
                $end = Carbon::now()->subMonths($m)->endOfMonth();

                $base = (float) $employee->salary_amount;
                $commissions = mt_rand(0, 400);
                $deduction = mt_rand(0, 100);
                $net = round($base + $commissions - $deduction, 2);

                Payslip::create([
                    'company_id' => $company->id,
                    'employee_id' => $employee->id,
                    'period_start' => $start->toDateString(),
                    'period_end' => $end->toDateString(),
                    'base_amount' => $base,
                    'bonuses' => 0,
                    'commissions' => $commissions,
                    'advance_deductions' => $deduction,
                    'other_deductions' => 0,
                    'net_amount' => $net,
                    'paid_amount' => $net,
                    'status' => 'paid',
                ]);
            }
        }

        // سلفة لبعض الموظفين.
        foreach (array_slice($employees, 0, 2) as $employee) {
            $amount = 1200;
            $count = 4;
            $advance = Advance::create([
                'company_id' => $company->id,
                'employee_id' => $employee->id,
                'amount' => $amount,
                'installments_count' => $count,
                'installment_amount' => $amount / $count,
                'first_due_month' => now()->format('Y-m'),
                'remaining_amount' => $amount,
                'status' => 'active',
            ]);

            for ($i = 0; $i < $count; $i++) {
                $advance->installments()->create([
                    'due_month' => now()->addMonths($i)->format('Y-m'),
                    'amount' => $amount / $count,
                    'status' => 'due',
                ]);
            }
        }
    }

    protected function generateBookings(Company $company, array $branches, array $customers, array $services, Carbon $start): void
    {
        $serviceList = array_values($services);
        $statuses = ['pending', 'confirmed', 'in_progress', 'completed', 'completed', 'cancelled', 'no_show'];

        for ($i = 0; $i < 120; $i++) {
            $customer = $customers[array_rand($customers)];
            $vehicle = $customer->vehicles()->first();
            $branch = $branches[array_rand($branches)];
            $startsAt = Carbon::createFromTimestamp(mt_rand($start->timestamp, Carbon::now()->addDays(10)->timestamp));
            $service = $serviceList[array_rand($serviceList)];

            $booking = Booking::create([
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'customer_id' => $customer->id,
                'vehicle_id' => $vehicle?->id,
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone,
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addMinutes($service->duration_minutes ?: 30),
                'status' => $statuses[array_rand($statuses)],
                'source' => ['web', 'manager', 'walk_in'][array_rand(['web', 'manager', 'walk_in'])],
            ]);

            $booking->services()->create([
                'service_id' => $service->id,
                'quantity' => 1,
                'price' => $service->priceFor($vehicle?->vehicle_class_id, $branch->id),
            ]);
        }
    }

    protected function createAuditSamples(Company $company, array $users): void
    {
        for ($i = 0; $i < 10; $i++) {
            AuditLog::create([
                'company_id' => $company->id,
                'user_id' => $users['owner']->id,
                'action' => 'created',
                'module' => ['invoices', 'inventory', 'expenses'][array_rand(['invoices', 'inventory', 'expenses'])],
                'description' => 'حركة تجريبية في سجل التدقيق',
                'ip_address' => '127.0.0.1',
            ]);
        }
    }

    /** إقفال كل الشهور السابقة للشهر الحالي مع لقطة أرشيفية. */
    protected function closeAccountingPeriods(Company $company, Carbon $start, User $owner): void
    {
        $cursor = $start->copy()->startOfMonth();
        $lastClosed = Carbon::now()->startOfMonth()->subMonth();

        while ($cursor <= $lastClosed) {
            $period = AccountingPeriod::updateOrCreate(
                ['company_id' => $company->id, 'type' => 'month', 'year' => $cursor->year, 'month' => $cursor->month],
                ['status' => 'closed', 'closed_by' => $owner->id, 'closed_at' => $cursor->copy()->endOfMonth()]
            );

            $revenue = (float) Invoice::query()
                ->where('company_id', $company->id)->where('type', 'sale')->where('status', 'paid')
                ->whereYear('issued_at', $cursor->year)->whereMonth('issued_at', $cursor->month)->sum('total');

            $expenses = (float) Expense::query()
                ->where('company_id', $company->id)
                ->whereYear('expense_date', $cursor->year)->whereMonth('expense_date', $cursor->month)->sum('amount');

            PeriodSnapshot::create([
                'accounting_period_id' => $period->id,
                'data' => [
                    'year' => $cursor->year, 'month' => $cursor->month,
                    'revenue' => $revenue, 'expenses' => $expenses,
                    'closed_by' => $owner->name, 'closed_at' => now()->toIso8601String(),
                ],
            ]);

            $cursor->addMonth();
        }
    }

    protected function sendSampleNotifications(Company $company, User $owner): void
    {
        $owner->notify(new SystemAlert('مرحباً بك في '.$company->name_ar, 'تم توليد بيانات تجريبية شاملة لشركتك.', 'sparkles', route('company.dashboard', ['company' => $company->slug], false)));
        $owner->notify(new SystemAlert('تنبيه مخزون', 'يرجى مراجعة أصناف المخزون التي وصلت للحد الأدنى.', 'alert-triangle', route('company.inventory.index', ['company' => $company->slug], false)));
    }
}
