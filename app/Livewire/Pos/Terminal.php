<?php

namespace App\Livewire\Pos;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerSubscription;
use App\Models\DiscountCode;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Service;
use App\Models\ServiceBundle;
use App\Models\Shift;
use App\Models\SubscriptionPlan;
use App\Models\Vehicle;
use App\Models\VehicleClass;
use App\Services\Invoices\InvoiceService;
use App\Services\Shifts\ShiftService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * شاشة الكاشير (نقطة البيع) كمكوّن Livewire.
 *
 * كيف تعمل؟
 * - كل خاصية public هي "حالة" تُحفظ تلقائيًا بين الطلبات (السلة، العميل، الخصم...).
 * - كل دالة عامة تُستدعى من الواجهة عبر wire:click / wire:model.
 * - عند الحفظ نستدعي InvoiceService الذي ينفّذ كل منطق الفاتورة داخل Transaction.
 *
 * ملاحظات على الحالات:
 * - services/products/plans: بيانات معروضة للاختيار (مصفوفات وليس موديلات).
 * - cart: سطور الفاتورة الحالية.
 * - parked: فواتير معلّقة (عدة سلال) للتبديل بينها.
 * - availableSubscriptions: اشتراكات العميل التي يمكنها تغطية خدمة.
 */
class Terminal extends Component
{
    // ===== الحالة الأساسية للشاشة =====
    /** الفرع الذي يعمل عليه الكاشير حاليًا. */
    public int $branchId;

    public string $branchName = '';

    public string $companySlug = '';

    public array $classes = [];

    public array $services = [];

    public array $products = [];

    public array $bundles = [];

    public array $plans = [];

    public array $employees = [];

    public string $discountCode = '';

    public ?int $appliedDiscountId = null;

    public ?int $vehicleClassId = null;

    public ?int $shiftId = null;

    public ?int $customerId = null;

    public string $customerName = '';

    public string $customerPhone = '';

    public array $vehicles = [];

    public ?int $vehicleId = null;

    public string $plate = '';

    public array $cart = [];

    public array $availableSubscriptions = [];

    public string $discountType = 'percent';

    public float $discountValue = 0;

    public array $payments = [['method' => 'cash', 'amount' => 0]];

    public array $parked = [];

    public ?int $lastInvoiceId = null;

    public string $lastInvoiceNumber = '';

    public string $message = '';

    public string $search = '';

    public int $openingCash = 0;

    public float $closingCash = 0;

    public string $shiftSummary = '';

    /**
     * التهيئة الأولى عند فتح الشاشة:
     * تحميل الفرع والفئات والخدمات والمنتجات والباقات وخطط الاشتراك والموظفين،
     * والبحث عن وردية مفتوحة للكاشير الحالي.
     */
    public function mount(int $branchId): void
    {
        $branch = Branch::query()->findOrFail($branchId);
        $this->branchId = $branch->id;
        $this->branchName = $branch->name;

        $tenantId = app(TenantContext::class)->id();
        $this->companySlug = $tenantId ? (Company::find($tenantId)?->slug ?? '') : '';

        $this->classes = VehicleClass::query()
            ->orderBy('sort_order')
            ->get(['id', 'name_ar'])
            ->map(fn ($class) => ['id' => $class->id, 'name' => $class->name_ar])
            ->all();

        $this->vehicleClassId = $this->classes[0]['id'] ?? null;

        $this->employees = Employee::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($employee) => ['id' => $employee->id, 'name' => $employee->name])
            ->all();

        $this->products = Item::query()
            ->where('item_class', 'retail')
            ->where('is_active', true)
            ->get()
            ->map(fn (Item $item) => [
                'id' => $item->id,
                'name' => $item->name_ar,
                'price' => (float) $item->sale_price,
                'cost' => (float) $item->cost_price,
            ])
            ->all();

        $this->bundles = ServiceBundle::query()
            ->where('is_active', true)
            ->get(['id', 'name_ar', 'price'])
            ->map(fn (ServiceBundle $bundle) => [
                'id' => $bundle->id,
                'name' => $bundle->name_ar,
                'price' => (float) $bundle->price,
            ])
            ->all();

        $this->plans = SubscriptionPlan::query()
            ->where('is_active', true)
            ->get()
            ->map(fn (SubscriptionPlan $plan) => [
                'id' => $plan->id,
                'name' => $plan->name,
                'price' => (float) $plan->price,
                'visits' => $plan->visits_count,
            ])
            ->all();

        $this->shiftId = Shift::query()
            ->where('branch_id', $this->branchId)
            ->where('user_id', auth()->id())
            ->where('status', 'open')
            ->latest('starts_at')
            ->value('id');

        $this->loadServices();
    }

    /**
     * إعادة حساب أسعار الخدمات وتوفرها حسب الفئة المختارة والفرع الحالي.
     * تُستدعى عند تغيير فئة السيارة أو استئناف فاتورة معلّقة.
     */
    public function loadServices(): void
    {
        $branchId = $this->branchId;
        $classId = $this->vehicleClassId;

        $this->services = Service::query()
            ->with(['category', 'prices', 'availability'])
            ->where('is_active', true)
            ->get()
            ->map(fn (Service $service) => [
                'id' => $service->id,
                'name' => $service->name_ar,
                'category' => $service->category?->name_ar ?? 'خدمات',
                'duration' => $service->duration_minutes,
                'price' => $service->priceFor($classId, $branchId),
                'available' => $classId ? $service->isAvailableFor($classId) : true,
            ])
            ->values()
            ->all();
    }

    public function selectClass(int $classId): void
    {
        $this->vehicleClassId = $classId;
        $this->loadServices();

        foreach ($this->cart as $index => $line) {
            if ($line['kind'] === 'service' && ! $line['is_covered_by_subscription']) {
                $service = collect($this->services)->firstWhere('id', $line['service_id']);
                $this->cart[$index]['unit_price'] = $service['price'] ?? $line['unit_price'];
            }
        }
    }

    /**
     * بحث العميل برقم الجوال أو برقم لوحة السيارة.
     * إن وُجد نُحمّل سياراته واشتراكاته، وإن لم يوجد نجهّز إنشاء عميل سريع.
     */
    public function searchCustomer(): void
    {
        $this->message = '';
        $term = trim($this->search);

        if ($term === '') {
            return;
        }

        $customer = Customer::query()
            ->where('phone', $term)
            ->orWhereHas('vehicles', fn ($query) => $query->where('plate_number', $term))
            ->first();

        if (! $customer) {
            $this->message = 'لم يتم العثور على العميل. يمكنك إدخال رقم الجوال والاسم لإنشاء عميل جديد.';
            $this->customerPhone = ctype_digit($term) ? $term : '';

            return;
        }

        $this->useCustomer($customer);
    }

    public function createCustomer(): void
    {
        $this->validate([
            'customerName' => ['required', 'string', 'max:100'],
            'customerPhone' => ['required', 'string', 'max:20'],
        ]);

        $customer = Customer::query()->firstOrCreate(
            ['phone' => $this->customerPhone],
            ['name' => $this->customerName, 'source' => 'pos']
        );

        $this->useCustomer($customer);
    }

    protected function useCustomer(Customer $customer): void
    {
        $this->customerId = $customer->id;
        $this->customerName = $customer->name;
        $this->customerPhone = $customer->phone;
        $this->vehicles = $customer->vehicles()
            ->get(['id', 'plate_number', 'vehicle_class_id', 'make', 'model'])
            ->map(fn (Vehicle $vehicle) => [
                'id' => $vehicle->id,
                'plate' => $vehicle->plate_number,
                'class_id' => $vehicle->vehicle_class_id,
                'label' => trim(($vehicle->make ?? '').' '.($vehicle->model ?? '').' · '.$vehicle->plate_number),
            ])
            ->all();

        $this->vehicleId = $this->vehicles[0]['id'] ?? null;
        $this->plate = $this->vehicles[0]['plate'] ?? '';

        $this->loadSubscriptions();
        $this->message = '';
    }

    /**
     * جلب اشتراكات العميل الفعّالة التي ما زال لديها زيارات متبقية،
     * مع قائمة الخدمات التي يغطيها كل اشتراك (لإظهار زر "استخدام الاشتراك").
     */
    protected function loadSubscriptions(): void
    {
        if (! $this->customerId) {
            $this->availableSubscriptions = [];

            return;
        }

        $this->availableSubscriptions = CustomerSubscription::query()
            ->with('plan.services')
            ->where('customer_id', $this->customerId)
            ->where('status', 'active')
            ->whereDate('expires_at', '>=', now()->toDateString())
            ->get()
            ->filter(fn (CustomerSubscription $subscription) => $subscription->remainingVisits() > 0)
            ->map(fn (CustomerSubscription $subscription) => [
                'id' => $subscription->id,
                'plan' => $subscription->plan?->name,
                'remaining' => $subscription->remainingVisits(),
                'service_ids' => $subscription->plan?->services->pluck('id')->all() ?? [],
            ])
            ->values()
            ->all();
    }

    public function clearCustomer(): void
    {
        $this->reset(['customerId', 'customerName', 'customerPhone', 'vehicles', 'vehicleId', 'plate', 'availableSubscriptions', 'search']);
    }

    public function selectVehicle(int $vehicleId): void
    {
        $this->vehicleId = $vehicleId;
        $vehicle = collect($this->vehicles)->firstWhere('id', $vehicleId);
        $this->plate = $vehicle['plate'] ?? $this->plate;

        if (! empty($vehicle['class_id'])) {
            $this->selectClass((int) $vehicle['class_id']);
        }
    }

    /**
     * إضافة خدمة إلى السلة:
     * - يمنع الخدمات غير المتاحة لهذه الفئة.
     * - يحسب تكلفتها التقديرية من وصفة المواد (لحساب الربح لاحقًا).
     */
    public function addService(int $serviceId): void
    {
        $service = collect($this->services)->firstWhere('id', $serviceId);

        if (! $service) {
            return;
        }

        if (! $service['available']) {
            $this->message = 'هذه الخدمة غير متاحة لهذه الفئة.';

            return;
        }

        $this->pushLine([
            'kind' => 'service',
            'service_id' => $service['id'],
            'name' => $service['name'],
            'unit_price' => (float) $service['price'],
            'cost' => Service::query()->find($service['id'])?->estimatedCostFor($this->vehicleClassId, $this->branchId) ?? 0,
        ]);
    }

    public function addProduct(int $itemId): void
    {
        $product = collect($this->products)->firstWhere('id', $itemId);

        if (! $product) {
            return;
        }

        $existing = collect($this->cart)->search(fn ($line) => $line['kind'] === 'product' && $line['item_id'] === $itemId);

        if ($existing !== false) {
            $this->cart[$existing]['quantity']++;

            return;
        }

        $this->pushLine([
            'kind' => 'product',
            'item_id' => $product['id'],
            'name' => $product['name'],
            'unit_price' => (float) $product['price'],
            'cost' => (float) $product['cost'],
        ]);
    }

    public function addBundle(int $bundleId): void
    {
        $bundle = ServiceBundle::query()->with('services')->find($bundleId);

        if (! $bundle) {
            return;
        }

        $this->pushLine([
            'kind' => 'bundle',
            'bundle_id' => $bundle->id,
            'name' => $bundle->name_ar,
            'unit_price' => (float) $bundle->price,
            'cost' => 0,
        ]);
    }

    /**
     * بيع خطة اشتراك: يتطلب عميلًا مسجّلًا (لأن الاشتراك يُربط بالعميل).
     * عند إتمام الفاتورة ينشئ InvoiceService اشتراك العميل تلقائيًا.
     */
    public function addSubscription(int $planId): void
    {
        if (! $this->customerId) {
            $this->message = 'يجب اختيار عميل مسجّل لبيع الاشتراك.';

            return;
        }

        $plan = collect($this->plans)->firstWhere('id', $planId);

        if (! $plan) {
            return;
        }

        $this->pushLine([
            'kind' => 'subscription_sale',
            'plan_id' => $plan['id'],
            'name' => 'اشتراك: '.$plan['name'],
            'unit_price' => (float) $plan['price'],
            'cost' => 0,
        ]);
    }

    /**
     * تطبيق كود خصم ترويجي:
     * - نتأكد أنه فعّال وغير منتهٍ ولم يتجاوز حد الاستخدام ويحققه الحد الأدنى للطلب.
     * - نضبط نوع وقيمة الخصم تلقائيًا، ويُحتسب استخدام الكود عند حفظ الفاتورة.
     */
    public function applyDiscountCode(): void
    {
        $code = DiscountCode::query()
            ->where('code', strtoupper(trim($this->discountCode)))
            ->first();

        if (! $code || ! $code->isValidFor($this->subtotal())) {
            $this->appliedDiscountId = null;
            $this->message = 'كود الخصم غير صالح أو لا ينطبق على هذا الطلب.';

            return;
        }

        $this->discountType = $code->type;
        $this->discountValue = (float) $code->value;
        $this->appliedDiscountId = $code->id;
        $this->message = 'تم تطبيق كود الخصم: '.$code->code;
    }

    protected function pushLine(array $line): void
    {
        $this->cart[] = array_merge([
            'key' => uniqid('line_'),
            'quantity' => 1,
            'is_covered_by_subscription' => false,
            'subscription_id' => null,
            'assigned_employee_id' => $this->employees[0]['id'] ?? null,
        ], $line);
    }

    public function increment(string $key): void
    {
        foreach ($this->cart as $index => $line) {
            if ($line['key'] === $key && ! $line['is_covered_by_subscription']) {
                $this->cart[$index]['quantity']++;
            }
        }
    }

    public function decrement(string $key): void
    {
        foreach ($this->cart as $index => $line) {
            if ($line['key'] !== $key) {
                continue;
            }

            if ($this->cart[$index]['quantity'] <= 1) {
                unset($this->cart[$index]);
                $this->cart = array_values($this->cart);
            } else {
                $this->cart[$index]['quantity']--;
            }

            return;
        }
    }

    public function removeLine(string $key): void
    {
        $this->cart = array_values(array_filter($this->cart, fn ($line) => $line['key'] !== $key));
    }

    public function assignEmployee(string $key, int $employeeId): void
    {
        foreach ($this->cart as $index => $line) {
            if ($line['key'] === $key) {
                $this->cart[$index]['assigned_employee_id'] = $employeeId;
            }
        }
    }

    /**
     * تغطية سطر الخدمة باشتراك العميل:
     * يصبح سعر الخدمة صفرًا، ويُستهلك زيارة واحدة من الاشتراك عند الحفظ.
     */
    public function coverWithSubscription(string $key): void
    {
        foreach ($this->cart as $index => $line) {
            if ($line['key'] !== $key) {
                continue;
            }

            $subscription = collect($this->availableSubscriptions)
                ->first(fn ($sub) => in_array($line['service_id'], $sub['service_ids'], true));

            if (! $subscription) {
                $this->message = 'لا يوجد اشتراك فعّال يغطي هذه الخدمة.';

                return;
            }

            $this->cart[$index]['is_covered_by_subscription'] = true;
            $this->cart[$index]['subscription_id'] = $subscription['id'];
            $this->cart[$index]['unit_price'] = 0;
            $this->cart[$index]['quantity'] = 1;
            $this->message = '';
        }
    }

    public function addPaymentRow(): void
    {
        $this->payments[] = ['method' => 'pos_card', 'amount' => 0];
    }

    public function removePaymentRow(int $index): void
    {
        unset($this->payments[$index]);
        $this->payments = array_values($this->payments);

        if ($this->payments === []) {
            $this->payments = [['method' => 'cash', 'amount' => 0]];
        }
    }

    public function fillFullPayment(): void
    {
        $this->payments = [['method' => 'cash', 'amount' => $this->totalWithVat()]];
    }

    /** فتح وردية جديدة برصيد الفكة الافتتاحي الذي يُدخله الكاشير. */
    public function openShift(): void
    {
        $service = app(ShiftService::class);
        $user = auth()->user();
        $branch = Branch::query()->findOrFail($this->branchId);

        $shift = $service->open($user, $branch, (float) $this->openingCash);
        $this->shiftId = $shift->id;
        $this->message = 'تم فتح الوردية برصيد افتتاحي '.number_format((float) $this->openingCash, 2).' ر.س.';
    }

    /**
     * الإغلاق الأعمى للوردية: يُدخل الكاشير النقدية الفعلية،
     * ويحسب النظام المتوقع والفارق (عجز/فائض) عبر ShiftService.
     */
    public function closeShift(): void
    {
        if (! $this->shiftId) {
            return;
        }

        $shift = Shift::find($this->shiftId);

        if (! $shift) {
            return;
        }

        $closed = app(ShiftService::class)->close($shift, (float) $this->closingCash);

        $this->shiftSummary = 'المبلغ المتوقع: '.number_format((float) $closed->expected_cash, 2)
            .' · المعلن: '.number_format((float) $closed->closing_cash_declared, 2)
            .' · الفارق: '.number_format((float) $closed->difference, 2).' ر.س';

        $this->shiftId = null;
        $this->closingCash = 0;
        $this->message = 'تم إغلاق الوردية بنجاح. '.$this->shiftSummary;
    }

    public function hold(): void
    {
        if ($this->cart === []) {
            return;
        }

        $this->parked[] = [
            'label' => $this->plate ?: ($this->customerName ?: 'فاتورة معلقة'),
            'cart' => $this->cart,
            'customerId' => $this->customerId,
            'customerName' => $this->customerName,
            'customerPhone' => $this->customerPhone,
            'vehicles' => $this->vehicles,
            'vehicleId' => $this->vehicleId,
            'plate' => $this->plate,
            'vehicleClassId' => $this->vehicleClassId,
            'availableSubscriptions' => $this->availableSubscriptions,
        ];

        $this->newSale();
    }

    public function resume(int $index): void
    {
        $parked = $this->parked[$index] ?? null;

        if (! $parked) {
            return;
        }

        $this->cart = $parked['cart'];
        $this->customerId = $parked['customerId'];
        $this->customerName = $parked['customerName'];
        $this->customerPhone = $parked['customerPhone'];
        $this->vehicles = $parked['vehicles'];
        $this->vehicleId = $parked['vehicleId'];
        $this->plate = $parked['plate'];
        $this->vehicleClassId = $parked['vehicleClassId'];
        $this->availableSubscriptions = $parked['availableSubscriptions'];

        array_splice($this->parked, $index, 1);
        $this->loadServices();
    }

    public function newSale(): void
    {
        $this->reset(['cart', 'customerId', 'customerName', 'customerPhone', 'vehicles', 'vehicleId', 'plate', 'availableSubscriptions', 'discountValue', 'search', 'lastInvoiceId', 'lastInvoiceNumber', 'message']);
        $this->payments = [['method' => 'cash', 'amount' => 0]];
        $this->discountType = 'percent';
        $this->discountValue = 0;
    }

    /**
     * إصدار الفاتورة:
     * يجمع السلة والمدفوعات والخصم والعميل ثم يفوّض الإنشاء إلى InvoiceService،
     * ويعرض رسالة نجاح مع رابط الطباعة، ولا يسمح بالبيع بدون وردية مفتوحة.
     */
    public function save(): void
    {
        $service = app(InvoiceService::class);
        $this->message = '';

        if (! $this->shiftId) {
            $this->message = 'يرجى فتح وردية أولاً قبل إصدار الفواتير.';

            return;
        }

        if ($this->cart === []) {
            $this->message = 'السلة فارغة. أضف خدمة أو منتجاً.';

            return;
        }

        $company = app(TenantContext::class)->has()
            ? Company::find(app(TenantContext::class)->id())
            : null;

        $branch = Branch::query()->findOrFail($this->branchId);

        $items = collect($this->cart)->map(fn ($line) => [
            'kind' => $line['kind'],
            'service_id' => $line['service_id'] ?? null,
            'bundle_id' => $line['bundle_id'] ?? null,
            'plan_id' => $line['plan_id'] ?? null,
            'item_id' => $line['item_id'] ?? null,
            'name_snapshot' => $line['name'],
            'quantity' => $line['quantity'],
            'unit_price' => $line['unit_price'],
            'cost' => $line['cost'] ?? 0,
            'is_covered_by_subscription' => $line['is_covered_by_subscription'],
            'subscription_id' => $line['subscription_id'],
            'assigned_employee_id' => $line['assigned_employee_id'],
        ])->all();

        $payments = collect($this->payments)
            ->filter(fn ($payment) => (float) $payment['amount'] > 0)
            ->map(fn ($payment) => ['method' => $payment['method'], 'amount' => (float) $payment['amount']])
            ->values()
            ->all();

        try {
            $invoice = $service->createSale([
                'customer_id' => $this->customerId,
                'vehicle_id' => $this->vehicleId,
                'shift_id' => $this->shiftId,
                'items' => $items,
                'discount_type' => $this->discountValue > 0 ? $this->discountType : null,
                'discount_value' => $this->discountValue,
                'payments' => $payments,
            ], $company, $branch, auth()->user());
        } catch (ValidationException $exception) {
            $this->message = collect($exception->errors())->flatten()->first();

            return;
        }

        if ($this->appliedDiscountId) {
            DiscountCode::query()->whereKey($this->appliedDiscountId)->increment('used_count');
        }

        $this->lastInvoiceId = $invoice->id;
        $this->lastInvoiceNumber = $invoice->number;
        $this->message = 'تم إصدار الفاتورة بنجاح.';
        $this->appliedDiscountId = null;
        $this->discountCode = '';

        $this->reset(['cart', 'customerId', 'customerName', 'customerPhone', 'vehicles', 'vehicleId', 'plate', 'availableSubscriptions', 'discountValue', 'search']);
        $this->payments = [['method' => 'cash', 'amount' => 0]];
    }

    /** مجموع السلة قبل الخصم والضريبة = Σ (السعر × الكمية). */
    public function subtotal(): float
    {
        return round(collect($this->cart)->sum(fn ($line) => (float) $line['unit_price'] * (float) $line['quantity']), 2);
    }

    /** مبلغ الخصم الفعلي: نسبة من المجموع أو مبلغ ثابت، وبحد أقصى المجموع نفسه. */
    public function discountAmount(): float
    {
        $subtotal = $this->subtotal();
        $value = (float) $this->discountValue;

        if ($value <= 0) {
            return 0.0;
        }

        $amount = $this->discountType === 'percent'
            ? $subtotal * $value / 100
            : $value;

        return round(min($amount, $subtotal), 2);
    }

    /** الضريبة = (المجموع − الخصم) × نسبة ضريبة الشركة ÷ 100. */
    public function vatAmount(): float
    {
        $rate = (float) (app(TenantContext::class)->has()
            ? Company::find(app(TenantContext::class)->id())?->vat_rate
            : 15);

        return round(($this->subtotal() - $this->discountAmount()) * $rate / 100, 2);
    }

    /** الإجمالي النهائي المستحق = المجموع − الخصم + الضريبة. */
    public function totalWithVat(): float
    {
        return round($this->subtotal() - $this->discountAmount() + $this->vatAmount(), 2);
    }

    public function paidTotal(): float
    {
        return round(collect($this->payments)->sum(fn ($payment) => (float) $payment['amount']), 2);
    }

    public function changeAmount(): float
    {
        return max(0, round($this->paidTotal() - $this->totalWithVat(), 2));
    }

    public function render()
    {
        $subtotal = $this->subtotal();
        $discount = $this->discountAmount();
        $vat = $this->vatAmount();
        $total = $this->totalWithVat();
        $paid = $this->paidTotal();
        $change = $this->changeAmount();

        $grouped = collect($this->services)->groupBy('category');

        $shift = $this->shiftId ? Shift::find($this->shiftId) : null;

        return view('livewire.pos.terminal', compact('subtotal', 'discount', 'vat', 'total', 'paid', 'change', 'grouped', 'shift'));
    }
}
