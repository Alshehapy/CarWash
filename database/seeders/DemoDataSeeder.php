<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\CommissionRule;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerSubscription;
use App\Models\DiscountCode;
use App\Models\Employee;
use App\Models\ExpenseCategory;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Service;
use App\Models\ServiceBundle;
use App\Models\ServiceCategory;
use App\Models\ServiceMaterial;
use App\Models\ServicePrice;
use App\Models\ServiceVehicleClassAvailability;
use App\Models\Shift;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\SubscriptionPlan;
use App\Models\Supplier;
use App\Models\SupportTicket;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleClass;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedLamaaCompany();
        $this->seedEliteCompany();

        app(TenantContext::class)->forget();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function seedLamaaCompany(): void
    {
        $company = Company::updateOrCreate(
            ['slug' => 'lamaa'],
            [
                'name_ar' => 'مغاسل لمعة',
                'name_en' => 'Lamaa Car Wash',
                'vat_number' => '310123456700003',
                'cr_number' => '1010123456',
                'building_number' => '1234',
                'street_name' => 'شارع العليا',
                'district' => 'الملز',
                'city' => 'الرياض',
                'postal_code' => '12629',
                'additional_number' => '5678',
                'phone' => '0112345678',
                'email' => 'info@lamaa.sa',
                'currency' => 'SAR',
                'vat_rate' => 15,
                'status' => 'active',
            ]
        );

        $this->activateTenant($company);

        $branch = Branch::updateOrCreate(
            ['company_id' => $company->id, 'code' => 'MLZ'],
            [
                'name' => 'فرع الملز',
                'type' => 'branch',
                'phone' => '0112345678',
                'address' => 'الرياض - الملز - شارع العليا',
                'capacity' => 6,
                'invoice_prefix' => 'MLZ',
                'is_active' => true,
                'working_hours' => [
                    'sat' => ['open' => '09:00', 'close' => '23:00'],
                    'sun' => ['open' => '09:00', 'close' => '23:00'],
                    'mon' => ['open' => '09:00', 'close' => '23:00'],
                    'tue' => ['open' => '09:00', 'close' => '23:00'],
                    'wed' => ['open' => '09:00', 'close' => '23:00'],
                    'thu' => ['open' => '09:00', 'close' => '23:00'],
                    'fri' => ['open' => '14:00', 'close' => '23:00'],
                ],
            ]
        );

        Branch::updateOrCreate(
            ['company_id' => $company->id, 'code' => 'WH'],
            [
                'name' => 'المستودع الرئيسي',
                'type' => 'warehouse',
                'capacity' => 0,
                'invoice_prefix' => 'WH',
                'is_active' => true,
            ]
        );

        $warehouse = Branch::where('company_id', $company->id)->where('code', 'WH')->first();

        $this->seedRoles($company);

        $users = [
            ['name' => 'مالك لمعة', 'email' => 'owner@lamaa.sa', 'role' => 'owner', 'job_title' => 'مالك', 'max' => 30, 'all' => true],
            ['name' => 'مدير الفرع', 'email' => 'manager@lamaa.sa', 'role' => 'branch_manager', 'job_title' => 'مدير فرع', 'max' => 15, 'all' => false],
            ['name' => 'سالم الكاشير', 'email' => 'cashier@lamaa.sa', 'role' => 'cashier', 'job_title' => 'كاشير', 'max' => 5, 'all' => false],
            ['name' => 'المحاسب', 'email' => 'accountant@lamaa.sa', 'role' => 'accountant', 'job_title' => 'محاسب', 'max' => 0, 'all' => true],
            ['name' => 'أمين المخزن', 'email' => 'storekeeper@lamaa.sa', 'role' => 'storekeeper', 'job_title' => 'أمين مخزن', 'max' => 0, 'all' => true],
        ];

        $createdUsers = [];

        foreach ($users as $data) {
            $user = User::updateOrCreate(
                ['company_id' => $company->id, 'email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => 'password',
                    'phone' => '05'.random_int(10000000, 99999999),
                    'job_title' => $data['job_title'],
                    'all_branches' => $data['all'],
                    'max_discount_percent' => $data['max'],
                    'is_active' => true,
                    'default_branch_id' => $branch->id,
                ]
            );

            $user->syncRoles([$data['role']]);

            if (! $data['all']) {
                $user->branches()->sync([$branch->id]);
            }

            $createdUsers[$data['role']] = $user;
        }

        $classes = $this->seedVehicleClasses($company);
        $services = $this->seedCatalog($company, $branch, $classes);
        [$units, $items] = $this->seedInventory($company, $branch, $warehouse);
        $this->seedRecipes($company, $services, $items);
        $this->seedCustomers($company, $classes, $services);
        $this->seedSubscription($company, $branch, $services);
        $this->seedHr($company, $branch, $createdUsers, $services);
        $this->seedDemoInvoices($company, $branch, $createdUsers['cashier'], $services, $classes);
    }

    protected function seedEliteCompany(): void
    {
        $company = Company::updateOrCreate(
            ['slug' => 'elite'],
            [
                'name_ar' => 'غسيل النخبة',
                'name_en' => 'Elite Wash',
                'city' => 'جدة',
                'phone' => '0122345678',
                'vat_rate' => 15,
                'status' => 'active',
            ]
        );

        $this->activateTenant($company);

        $branch = Branch::updateOrCreate(
            ['company_id' => $company->id, 'code' => 'ELT'],
            [
                'name' => 'فرع النخبة',
                'type' => 'branch',
                'capacity' => 4,
                'invoice_prefix' => 'ELT',
                'is_active' => true,
            ]
        );

        $this->seedRoles($company);

        $owner = User::updateOrCreate(
            ['company_id' => $company->id, 'email' => 'owner@elite.sa'],
            [
                'name' => 'مالك النخبة',
                'password' => 'password',
                'all_branches' => true,
                'max_discount_percent' => 30,
                'is_active' => true,
                'default_branch_id' => $branch->id,
            ]
        );
        $owner->syncRoles(['owner']);

        $classes = $this->seedVehicleClasses($company);
        $this->seedCatalog($company, $branch, $classes);
    }

    protected function activateTenant(Company $company): void
    {
        app(TenantContext::class)->set($company->id);
        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function seedRoles(Company $company): void
    {
        foreach (config('lamaa.roles') as $roleName => $permissions) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
                'company_id' => $company->id,
            ]);

            if ($permissions === ['*']) {
                $role->syncPermissions(Permission::all());
            } else {
                $role->syncPermissions($permissions);
            }
        }
    }

    /**
     * @return Collection<string, VehicleClass>
     */
    protected function seedVehicleClasses(Company $company): Collection
    {
        $definitions = [
            ['name_ar' => 'سيدان', 'name_en' => 'Sedan', 'sort_order' => 1],
            ['name_ar' => 'SUV', 'name_en' => 'SUV', 'sort_order' => 2],
            ['name_ar' => 'بيك آب', 'name_en' => 'Pickup', 'sort_order' => 3],
            ['name_ar' => 'شاحنة', 'name_en' => 'Truck', 'sort_order' => 4],
            ['name_ar' => 'فارهة', 'name_en' => 'Luxury', 'sort_order' => 5],
            ['name_ar' => 'دراجة نارية', 'name_en' => 'Motorcycle', 'sort_order' => 6],
        ];

        $classes = collect();

        foreach ($definitions as $definition) {
            $class = VehicleClass::updateOrCreate(
                ['company_id' => $company->id, 'name_ar' => $definition['name_ar']],
                $definition + ['company_id' => $company->id]
            );
            $classes->put($class->name_ar, $class);
        }

        return $classes;
    }

    /**
     * @param  Collection<string, VehicleClass>  $classes
     * @return Collection<string, Service>
     */
    protected function seedCatalog(Company $company, Branch $branch, Collection $classes): Collection
    {
        $categoryNames = ['غسيل خارجي', 'غسيل داخلي', 'تلميع', 'حماية ولمعان'];
        $categories = collect();

        foreach ($categoryNames as $index => $name) {
            $category = ServiceCategory::updateOrCreate(
                ['company_id' => $company->id, 'name_ar' => $name],
                ['name_en' => null, 'sort_order' => $index + 1, 'company_id' => $company->id]
            );
            $categories->put($name, $category);
        }

        $definitions = [
            ['name' => 'غسيل خارجي سريع', 'cat' => 'غسيل خارجي', 'duration' => 20, 'prices' => ['سيدان' => 35, 'SUV' => 50, 'بيك آب' => 60, 'شاحنة' => 70, 'فارهة' => 60, 'دراجة نارية' => 15]],
            ['name' => 'غسيل داخلي وخارجي', 'cat' => 'غسيل خارجي', 'duration' => 40, 'prices' => ['سيدان' => 60, 'SUV' => 80, 'بيك آب' => 95, 'شاحنة' => 110, 'فارهة' => 90, 'دراجة نارية' => 25]],
            ['name' => 'غسيل بخار', 'cat' => 'غسيل خارجي', 'duration' => 45, 'prices' => ['سيدان' => 50, 'SUV' => 70, 'بيك آب' => 85, 'شاحنة' => 100, 'فارهة' => 80, 'دراجة نارية' => 20]],
            ['name' => 'تلميع إطارات', 'cat' => 'تلميع', 'duration' => 15, 'uniform' => 15],
            ['name' => 'تعطير داخلي', 'cat' => 'غسيل داخلي', 'duration' => 10, 'uniform' => 20],
            ['name' => 'حماية نانو شمعية', 'cat' => 'حماية ولمعان', 'duration' => 60, 'uniform' => 150],
            ['name' => 'تلميع ساطع', 'cat' => 'حماية ولمعان', 'duration' => 90, 'uniform' => 250],
        ];

        $services = collect();

        foreach ($definitions as $definition) {
            $service = Service::updateOrCreate(
                ['company_id' => $company->id, 'name_ar' => $definition['name']],
                [
                    'company_id' => $company->id,
                    'category_id' => $categories[$definition['cat']]->id,
                    'type' => 'service',
                    'duration_minutes' => $definition['duration'],
                    'is_active' => true,
                    'show_online' => true,
                ]
            );

            $service->prices()->delete();

            if (isset($definition['uniform'])) {
                ServicePrice::create([
                    'service_id' => $service->id,
                    'vehicle_class_id' => null,
                    'branch_id' => null,
                    'price' => $definition['uniform'],
                ]);
            } else {
                foreach ($definition['prices'] as $className => $price) {
                    ServicePrice::create([
                        'service_id' => $service->id,
                        'vehicle_class_id' => $classes[$className]->id,
                        'branch_id' => $branch->id,
                        'price' => $price,
                    ]);
                }
            }

            $services->put($service->name_ar, $service);
        }

        // Availability matrix: polishing is not offered for motorcycles.
        if ($classes->has('دراجة نارية')) {
            ServiceVehicleClassAvailability::updateOrCreate(
                [
                    'service_id' => $services['تلميع ساطع']->id,
                    'vehicle_class_id' => $classes['دراجة نارية']->id,
                ],
                ['is_available' => false]
            );
        }

        // Bundle deal.
        $bundle = ServiceBundle::updateOrCreate(
            ['company_id' => $company->id, 'name_ar' => 'باقة لمعة VIP'],
            ['name_en' => 'Lamaa VIP Bundle', 'price' => 120, 'is_active' => true]
        );
        $bundle->services()->sync([
            $services['غسيل داخلي وخارجي']->id => ['quantity' => 1],
            $services['تلميع إطارات']->id => ['quantity' => 1],
            $services['حماية نانو شمعية']->id => ['quantity' => 1],
        ]);

        return $services;
    }

    /**
     * @return array{0: Collection<string, Unit>, 1: Collection<string, Item>}
     */
    protected function seedInventory(Company $company, Branch $branch, ?Branch $warehouse): array
    {
        $unitDefs = ['لتر' => 'L', 'حبة' => 'PCS', 'كرتون' => 'CTN', 'جالون' => 'GAL'];
        $units = collect();
        foreach ($unitDefs as $name => $code) {
            $units->put($name, Unit::updateOrCreate(
                ['company_id' => $company->id, 'name' => $name],
                ['code' => $code, 'company_id' => $company->id]
            ));
        }

        $categoryDefs = ['مواد كيميائية', 'عُهد وأدوات', 'منتجات تجزئة'];
        $categories = collect();
        foreach ($categoryDefs as $name) {
            $categories->put($name, ItemCategory::updateOrCreate(
                ['company_id' => $company->id, 'name' => $name],
                ['company_id' => $company->id]
            ));
        }

        $itemDefs = [
            ['code' => 'CHM-001', 'name' => 'شامبو سيارات مركّز', 'class' => 'main', 'cat' => 'مواد كيميائية', 'unit' => 'لتر', 'min' => 5, 'reorder' => 20, 'cost' => 18, 'sale' => 0, 'diluted' => true, 'water' => 5],
            ['code' => 'PLS-001', 'name' => 'ملمع إطارات', 'class' => 'main', 'cat' => 'مواد كيميائية', 'unit' => 'لتر', 'min' => 3, 'reorder' => 10, 'cost' => 25, 'sale' => 0, 'diluted' => false, 'water' => 0],
            ['code' => 'GLS-001', 'name' => 'منظف زجاج', 'class' => 'main', 'cat' => 'مواد كيميائية', 'unit' => 'لتر', 'min' => 3, 'reorder' => 10, 'cost' => 12, 'sale' => 0, 'diluted' => false, 'water' => 0],
            ['code' => 'TWL-001', 'name' => 'مناشف مايكروفايبر', 'class' => 'simple', 'cat' => 'عُهد وأدوات', 'unit' => 'حبة', 'min' => 20, 'reorder' => 50, 'cost' => 4, 'sale' => 0, 'diluted' => false, 'water' => 0],
            ['code' => 'SPG-001', 'name' => 'إسفنج غسيل', 'class' => 'simple', 'cat' => 'عُهد وأدوات', 'unit' => 'حبة', 'min' => 20, 'reorder' => 50, 'cost' => 2, 'sale' => 0, 'diluted' => false, 'water' => 0],
            ['code' => 'AIR-001', 'name' => 'معطر جو فاخر', 'class' => 'retail', 'cat' => 'منتجات تجزئة', 'unit' => 'حبة', 'min' => 10, 'reorder' => 30, 'cost' => 12, 'sale' => 25, 'diluted' => false, 'water' => 0],
            ['code' => 'DSH-001', 'name' => 'ملمع داشبورد', 'class' => 'retail', 'cat' => 'منتجات تجزئة', 'unit' => 'حبة', 'min' => 10, 'reorder' => 20, 'cost' => 10, 'sale' => 20, 'diluted' => false, 'water' => 0],
        ];

        $items = collect();

        foreach ($itemDefs as $definition) {
            $item = Item::updateOrCreate(
                ['company_id' => $company->id, 'code' => $definition['code']],
                [
                    'company_id' => $company->id,
                    'name_ar' => $definition['name'],
                    'item_class' => $definition['class'],
                    'category_id' => $categories[$definition['cat']]->id,
                    'unit_id' => $units[$definition['unit']]->id,
                    'min_stock' => $definition['min'],
                    'reorder_qty' => $definition['reorder'],
                    'is_diluted' => $definition['diluted'],
                    'dilution_water_parts' => $definition['water'],
                    'cost_price' => $definition['cost'],
                    'sale_price' => $definition['sale'],
                    'is_active' => true,
                ]
            );

            $items->put($definition['code'], $item);
        }

        $stockLevels = [
            'CHM-001' => [40, 100],
            'PLS-001' => [15, 40],
            'GLS-001' => [12, 30],
            'TWL-001' => [120, 300],
            'SPG-001' => [100, 200],
            'AIR-001' => [40, 0],
            'DSH-001' => [30, 0],
        ];

        foreach ($stockLevels as $code => [$branchQty, $warehouseQty]) {
            $item = $items[$code];

            StockBalance::updateOrCreate(
                ['branch_id' => $branch->id, 'item_id' => $item->id],
                ['company_id' => $company->id, 'quantity' => $branchQty, 'avg_cost' => $item->cost_price]
            );

            StockMovement::create([
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'item_id' => $item->id,
                'type' => 'opening',
                'quantity' => $branchQty,
                'unit_cost' => $item->cost_price,
                'total_cost' => $branchQty * $item->cost_price,
                'balance_after' => $branchQty,
                'notes' => 'رصيد افتتاحي',
                'occurred_at' => now()->subDays(30),
                'created_by' => null,
            ]);

            if ($warehouse && $warehouseQty > 0) {
                StockBalance::updateOrCreate(
                    ['branch_id' => $warehouse->id, 'item_id' => $item->id],
                    ['company_id' => $company->id, 'quantity' => $warehouseQty, 'avg_cost' => $item->cost_price]
                );
            }
        }

        return [$units, $items];
    }

    protected function seedRecipes(Company $company, Collection $services, Collection $items): void
    {
        $recipes = [
            ['service' => 'غسيل داخلي وخارجي', 'item' => 'CHM-001', 'quantity' => 0.05],
            ['service' => 'غسيل داخلي وخارجي', 'item' => 'PLS-001', 'quantity' => 0.02],
            ['service' => 'غسيل خارجي سريع', 'item' => 'CHM-001', 'quantity' => 0.03],
            ['service' => 'تلميع ساطع', 'item' => 'PLS-001', 'quantity' => 0.05],
        ];

        foreach ($recipes as $recipe) {
            if (! isset($services[$recipe['service']], $items[$recipe['item']])) {
                continue;
            }

            ServiceMaterial::updateOrCreate(
                [
                    'service_id' => $services[$recipe['service']]->id,
                    'item_id' => $items[$recipe['item']]->id,
                    'vehicle_class_id' => null,
                ],
                ['quantity' => $recipe['quantity']]
            );
        }
    }

    /**
     * @param  Collection<string, VehicleClass>  $classes
     */
    protected function seedCustomers(Company $company, Collection $classes, Collection $services): void
    {
        $customer = Customer::updateOrCreate(
            ['company_id' => $company->id, 'phone' => '0501111111'],
            [
                'name' => 'أحمد العتيبي',
                'email' => 'ahmed@example.com',
                'wallet_balance' => 150,
                'loyalty_points' => 30,
                'source' => 'pos',
            ]
        );

        Vehicle::updateOrCreate(
            ['company_id' => $company->id, 'plate_number' => 'ABC-1234'],
            [
                'customer_id' => $customer->id,
                'vehicle_class_id' => $classes['سيدان']->id,
                'make' => 'تويوتا',
                'model' => 'كامري',
                'color' => 'أبيض',
            ]
        );

        $customer2 = Customer::updateOrCreate(
            ['company_id' => $company->id, 'phone' => '0502222222'],
            [
                'name' => 'سارة القحطاني',
                'wallet_balance' => 0,
                'loyalty_points' => 10,
                'source' => 'booking',
            ]
        );

        Vehicle::updateOrCreate(
            ['company_id' => $company->id, 'plate_number' => 'XYZ-9876'],
            [
                'customer_id' => $customer2->id,
                'vehicle_class_id' => $classes['SUV']->id,
                'make' => 'هيونداي',
                'model' => 'توسان',
                'color' => 'أسود',
            ]
        );
    }

    protected function seedSubscription(Company $company, Branch $branch, Collection $services): void
    {
        $plan = SubscriptionPlan::updateOrCreate(
            ['company_id' => $company->id, 'name' => 'باقة لمعة الذهبية'],
            ['price' => 120, 'visits_count' => 5, 'validity_days' => 60, 'is_active' => true]
        );

        $plan->services()->sync([$services['غسيل داخلي وخارجي']->id]);

        $customer = Customer::where('company_id', $company->id)->where('phone', '0501111111')->first();
        $vehicle = $customer?->vehicles()->first();

        if ($customer) {
            CustomerSubscription::updateOrCreate(
                ['company_id' => $company->id, 'customer_id' => $customer->id, 'plan_id' => $plan->id],
                [
                    'vehicle_id' => $vehicle?->id,
                    'branch_id' => $branch->id,
                    'visits_total' => 5,
                    'visits_used' => 1,
                    'starts_at' => now()->subDays(10)->toDateString(),
                    'expires_at' => now()->addDays(50)->toDateString(),
                    'status' => 'active',
                    'price_paid' => 120,
                ]
            );
        }
    }

    protected function seedHr(Company $company, Branch $branch, array $users, Collection $services): void
    {
        foreach (['إيجار', 'كهرباء ومياه', 'صيانة معدات', 'إكراميات', 'نقل', 'ضيافة'] as $name) {
            ExpenseCategory::updateOrCreate(
                ['company_id' => $company->id, 'name' => $name],
                ['company_id' => $company->id]
            );
        }

        foreach ([
            ['name' => 'شركة مواد الغسيل', 'phone' => '0111111111'],
            ['name' => 'مؤسسة النخبة للتوريدات', 'phone' => '0122222222'],
        ] as $supplier) {
            Supplier::updateOrCreate(
                ['company_id' => $company->id, 'name' => $supplier['name']],
                ['phone' => $supplier['phone']]
            );
        }

        $employees = [
            ['name' => 'محمد الغامدي', 'job' => 'فني غسيل', 'salary' => 3000, 'user' => null],
            ['name' => 'خالد الشهري', 'job' => 'فني تلميع', 'salary' => 3500, 'user' => null],
            ['name' => 'عبدالله الحربي', 'job' => 'مشرف فرع', 'salary' => 5000, 'user' => $users['branch_manager']->id ?? null],
        ];

        foreach ($employees as $data) {
            Employee::updateOrCreate(
                ['company_id' => $company->id, 'name' => $data['name']],
                [
                    'branch_id' => $branch->id,
                    'user_id' => $data['user'],
                    'job_title' => $data['job'],
                    'salary_type' => 'monthly',
                    'salary_amount' => $data['salary'],
                    'hire_date' => now()->subYear()->toDateString(),
                    'is_active' => true,
                ]
            );
        }

        CommissionRule::updateOrCreate(
            ['company_id' => $company->id, 'service_id' => $services['غسيل داخلي وخارجي']->id],
            ['type' => 'fixed', 'value' => 5, 'is_active' => true]
        );

        CommissionRule::updateOrCreate(
            ['company_id' => $company->id, 'service_id' => $services['تلميع ساطع']->id],
            ['type' => 'fixed', 'value' => 20, 'is_active' => true]
        );

        SupportTicket::updateOrCreate(
            ['company_id' => $company->id, 'subject' => 'استفسار عن الفوترة الإلكترونية'],
            [
                'user_id' => $users['owner']->id ?? null,
                'message' => 'نود التأكد من طريقة إظهار رمز QR على الفاتورة الحرارية، وهل يمكن طباعة نسخة بدون دفع؟',
                'status' => 'replied',
                'priority' => 'normal',
                'admin_reply' => 'مرحباً، رمز QR يظهر تلقائياً أسفل الفاتورة، ويمكن استخدام خيار «طباعة بدون دفع» من شاشة الكاشير.',
                'replied_at' => now(),
            ]
        );

        DiscountCode::updateOrCreate(
            ['company_id' => $company->id, 'code' => 'WELCOME10'],
            [
                'type' => 'percent',
                'value' => 10,
                'min_order' => 50,
                'max_uses' => 100,
                'expires_at' => now()->addDays(90)->toDateString(),
                'is_active' => true,
            ]
        );
    }

    protected function seedDemoInvoices(Company $company, Branch $branch, User $cashier, Collection $services, Collection $classes): void
    {
        $customer = Customer::where('company_id', $company->id)->where('phone', '0501111111')->first();
        $vehicle = $customer?->vehicles()->first();

        $shift = Shift::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'user_id' => $cashier->id,
            'starts_at' => now()->subDay()->setTime(9, 0),
            'ends_at' => now()->subDay()->setTime(18, 0),
            'status' => 'closed',
            'opening_cash' => 200,
            'closing_cash_declared' => 480,
            'expected_cash' => 480,
            'difference' => 0,
        ]);

        $serviceList = $services->values();
        $classList = $classes->values();
        $serial = 1;

        for ($i = 0; $i < 6; $i++) {
            $service = $serviceList[random_int(0, $serviceList->count() - 1)];
            $class = $classList[random_int(0, $classList->count() - 1)];
            $price = $service->priceFor($class->id, $branch->id);
            $quantity = 1;
            $subtotal = round($price * $quantity, 2);
            $vat = round($subtotal * 0.15, 2);
            $total = round($subtotal + $vat, 2);
            $issuedAt = now()->subDay()->setTime(random_int(9, 17), random_int(0, 59));

            $invoice = Invoice::create([
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'number' => sprintf('MLZ-%s-%05d', $issuedAt->year, $serial++),
                'type' => 'sale',
                'customer_id' => $i % 2 === 0 ? $customer?->id : null,
                'vehicle_id' => $i % 2 === 0 ? $vehicle?->id : null,
                'shift_id' => $shift->id,
                'status' => 'paid',
                'subtotal' => $subtotal,
                'vat_rate' => 15,
                'vat_amount' => $vat,
                'total' => $total,
                'paid_amount' => $total,
                'cashier_id' => $cashier->id,
                'issued_at' => $issuedAt,
            ]);

            $invoice->items()->create([
                'kind' => 'service',
                'service_id' => $service->id,
                'name_snapshot' => $service->name_ar,
                'quantity' => $quantity,
                'unit_price' => $price,
                'subtotal' => $subtotal,
            ]);

            $invoice->payments()->create([
                'shift_id' => $shift->id,
                'method' => $i % 3 === 0 ? 'pos_card' : 'cash',
                'amount' => $total,
                'paid_at' => $issuedAt,
            ]);
        }
    }
}
