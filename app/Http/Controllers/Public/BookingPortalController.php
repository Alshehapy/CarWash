<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleClass;
use App\Notifications\SystemAlert;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Spatie\Permission\PermissionRegistrar;

/**
 * بوابة الحجز العامة: عرض الفروع/الخدمات/الفئات، وإنشاء حجز للعميل
 * (مع إنشاء العميل والسيارة تلقائيًا وإشعار مديري الفرع).
 */
class BookingPortalController extends Controller
{
    public function show(Company $company): View
    {
        $this->activate($company);

        $branches = $company->branches()
            ->where('type', 'branch')
            ->where('is_active', true)
            ->get();

        $classes = VehicleClass::query()->orderBy('sort_order')->get();

        $services = Service::query()
            ->where('is_active', true)
            ->where('show_online', true)
            ->with(['category', 'prices'])
            ->orderBy('category_id')
            ->get();

        $branchId = $branches->first()?->id;

        $priceMatrix = [];
        foreach ($services as $service) {
            foreach ($classes as $class) {
                $priceMatrix[$service->id][$class->id] = $service->isAvailableFor($class->id)
                    ? $service->priceFor($class->id, $branchId)
                    : null;
            }
        }

        return view('public.booking', compact('company', 'branches', 'classes', 'services', 'priceMatrix'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $this->activate($company);

        $data = $request->validate([
            'branch_id' => ['required', 'integer'],
            'vehicle_class_id' => ['required', 'integer'],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['integer'],
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'plate_number' => ['nullable', 'string', 'max:20'],
            'starts_at' => ['required', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $branch = $company->branches()->where('type', 'branch')->where('is_active', true)->find($data['branch_id']);
        abort_unless($branch, 422, 'الفرع غير متاح للحجز.');

        $class = VehicleClass::query()->find($data['vehicle_class_id']);
        abort_unless($class, 422, 'فئة السيارة غير صحيحة.');

        $services = Service::query()
            ->where('is_active', true)
            ->whereIn('id', $data['service_ids'])
            ->get();

        abort_if($services->isEmpty(), 422, 'يرجى اختيار خدمة واحدة على الأقل.');

        $duration = max(30, (int) $services->sum('duration_minutes'));
        $startsAt = Carbon::parse($data['starts_at']);

        $customer = Customer::query()->firstOrCreate(
            ['company_id' => $company->id, 'phone' => $data['customer_phone']],
            [
                'name' => $data['customer_name'],
                'source' => 'booking',
            ]
        );

        $vehicle = null;

        if (! empty($data['plate_number'])) {
            $vehicle = Vehicle::query()->firstOrCreate(
                ['company_id' => $company->id, 'plate_number' => $data['plate_number']],
                [
                    'customer_id' => $customer->id,
                    'vehicle_class_id' => $class->id,
                ]
            );
        }

        $booking = Booking::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle?->id,
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addMinutes($duration),
            'status' => 'pending',
            'source' => 'web',
            'notes' => $data['notes'] ?? null,
        ]);

        foreach ($services as $service) {
            $booking->services()->create([
                'service_id' => $service->id,
                'quantity' => 1,
                'price' => $service->priceFor($class->id, $branch->id),
            ]);
        }

        $this->notifyManagers($company, $booking);

        return redirect()
            ->route('booking.portal', ['company' => $company->slug])
            ->with('booking_success', 'تم استلام حجزك بنجاح. سنؤكد الموعد قريباً عبر رقم الجوال.');
    }

    protected function notifyManagers(Company $company, Booking $booking): void
    {
        $recipients = User::query()
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->get()
            ->filter(fn (User $user) => $user->hasAnyRole(['owner', 'branch_manager']));

        foreach ($recipients as $user) {
            $user->notify(new SystemAlert(
                'حجز جديد',
                'حجز من '.$booking->customer_name.' يوم '.$booking->starts_at->format('Y-m-d H:i'),
                'calendar-check',
                route('company.bookings.index', ['company' => $company->slug], false),
            ));
        }
    }

    protected function activate(Company $company): void
    {
        app(TenantContext::class)->set($company->id);
        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
    }
}
