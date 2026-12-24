<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Item;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServicePrice;
use App\Models\ServiceVehicleClassAvailability;
use App\Models\VehicleClass;
use App\Services\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * إدارة الخدمات (CRUD): الأسعار لكل فئة، مصفوفة التوفر،
 * ووصفة المواد التقديرية لحساب التكلفة.
 */
class ServiceController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $services = Service::query()
            ->with(['category', 'prices', 'availability'])
            ->orderBy('category_id')
            ->orderBy('name_ar')
            ->get();

        return view('company.services.index', compact('services'));
    }

    public function create(Request $request, Company $company): View
    {
        return $this->form(new Service(['is_active' => true, 'show_online' => true, 'duration_minutes' => 30]), $company);
    }

    public function edit(Request $request, Company $company, Service $service): View
    {
        return $this->form($service->load(['prices', 'availability']), $company);
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $service = new Service;
        $this->persist($request, $service);

        return redirect()
            ->route('company.services.index', ['company' => $company->slug])
            ->with('status', 'تم إنشاء الخدمة بنجاح.');
    }

    public function update(Request $request, Company $company, Service $service): RedirectResponse
    {
        $this->persist($request, $service);

        return redirect()
            ->route('company.services.index', ['company' => $company->slug])
            ->with('status', 'تم تحديث الخدمة بنجاح.');
    }

    public function destroy(Request $request, Company $company, Service $service): RedirectResponse
    {
        app(AuditLogger::class)->log('deleted', 'services', 'حذف خدمة: '.$service->name_ar, $service);
        $service->delete();

        return back()->with('status', 'تم حذف الخدمة.');
    }

    protected function form(Service $service, Company $company): View
    {
        $categories = ServiceCategory::query()->orderBy('name_ar')->get();
        $classes = VehicleClass::query()->orderBy('sort_order')->get();
        $items = Item::query()->where('is_active', true)->orderBy('name_ar')->get();

        return view('company.services.form', compact('service', 'categories', 'classes', 'items'));
    }

    protected function persist(Request $request, Service $service): void
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'type' => ['required', 'in:service,addon'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'is_active' => ['nullable', 'boolean'],
            'show_online' => ['nullable', 'boolean'],
            'prices' => ['nullable', 'array'],
            'prices.*' => ['nullable', 'numeric', 'min:0'],
            'available' => ['nullable', 'array'],
            'available.*' => ['integer'],
            'materials' => ['nullable', 'array'],
            'materials.*.item_id' => ['nullable', 'integer', 'exists:items,id'],
            'materials.*.vehicle_class_id' => ['nullable', 'integer', 'exists:vehicle_classes,id'],
            'materials.*.quantity' => ['nullable', 'numeric', 'min:0'],
        ]);

        $isNew = ! $service->exists;

        $service->fill([
            'company_id' => $service->company_id ?: app(TenantContext::class)->id(),
            'name_ar' => $data['name_ar'],
            'name_en' => $data['name_en'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'type' => $data['type'],
            'duration_minutes' => $data['duration_minutes'],
            'is_active' => $request->boolean('is_active'),
            'show_online' => $request->boolean('show_online'),
        ])->save();

        $service->prices()->delete();

        foreach ($data['prices'] ?? [] as $classId => $price) {
            if ($price === null || $price === '') {
                continue;
            }

            ServicePrice::create([
                'service_id' => $service->id,
                'vehicle_class_id' => (int) $classId,
                'branch_id' => null,
                'price' => (float) $price,
            ]);
        }

        $available = array_map('intval', $data['available'] ?? []);

        VehicleClass::query()->pluck('id')->each(function (int $classId) use ($service, $available): void {
            ServiceVehicleClassAvailability::updateOrCreate(
                ['service_id' => $service->id, 'vehicle_class_id' => $classId],
                ['is_available' => in_array($classId, $available, true)]
            );
        });

        $service->materials()->delete();

        foreach ($data['materials'] ?? [] as $row) {
            if (empty($row['item_id']) || (float) ($row['quantity'] ?? 0) <= 0) {
                continue;
            }

            $service->materials()->create([
                'item_id' => $row['item_id'],
                'vehicle_class_id' => $row['vehicle_class_id'] ?: null,
                'quantity' => $row['quantity'],
            ]);
        }

        app(AuditLogger::class)->log($isNew ? 'created' : 'updated', 'services', 'حفظ خدمة: '.$service->name_ar, $service);
    }
}
