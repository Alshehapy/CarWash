<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Service;
use App\Models\SubscriptionPlan;
use App\Services\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * إدارة خطط الاشتراك بالزيارات (CRUD) وربطها بالخدمات المشمولة.
 */
class PlanController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $plans = SubscriptionPlan::query()->with('services')->withCount('subscriptions')->orderBy('name')->get();

        return view('company.plans.index', compact('plans'));
    }

    public function create(Request $request, Company $company): View
    {
        return $this->form(new SubscriptionPlan(['is_active' => true, 'visits_count' => 5, 'validity_days' => 60]), $company);
    }

    public function edit(Request $request, Company $company, SubscriptionPlan $plan): View
    {
        return $this->form($plan->load('services'), $company);
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $plan = new SubscriptionPlan;
        $this->persist($request, $plan);

        return redirect()->route('company.plans.index', ['company' => $company->slug])->with('status', 'تم إنشاء خطة الاشتراك.');
    }

    public function update(Request $request, Company $company, SubscriptionPlan $plan): RedirectResponse
    {
        $this->persist($request, $plan);

        return redirect()->route('company.plans.index', ['company' => $company->slug])->with('status', 'تم تحديث خطة الاشتراك.');
    }

    public function destroy(Request $request, Company $company, SubscriptionPlan $plan): RedirectResponse
    {
        if ($plan->subscriptions()->exists()) {
            return back()->withErrors(['plan' => 'لا يمكن حذف خطة مرتبطة باشتراكات قائمة.']);
        }

        app(AuditLogger::class)->log('deleted', 'subscriptions', 'حذف خطة: '.$plan->name, $plan);
        $plan->delete();

        return back()->with('status', 'تم حذف خطة الاشتراك.');
    }

    protected function form(SubscriptionPlan $plan, Company $company): View
    {
        $services = Service::query()->orderBy('name_ar')->get();

        return view('company.plans.form', compact('plan', 'services'));
    }

    protected function persist(Request $request, SubscriptionPlan $plan): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0'],
            'visits_count' => ['required', 'integer', 'min:1'],
            'validity_days' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['integer', 'exists:services,id'],
        ]);

        $plan->fill([
            'company_id' => $plan->company_id ?: app(TenantContext::class)->id(),
            'name' => $data['name'],
            'price' => $data['price'],
            'visits_count' => $data['visits_count'],
            'validity_days' => $data['validity_days'],
            'is_active' => $request->boolean('is_active'),
        ])->save();

        $plan->services()->sync($data['service_ids']);

        app(AuditLogger::class)->log($plan->wasRecentlyCreated ? 'created' : 'updated', 'subscriptions', 'حفظ خطة: '.$plan->name, $plan);
    }
}
