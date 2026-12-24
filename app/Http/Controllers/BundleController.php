<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Service;
use App\Models\ServiceBundle;
use App\Services\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * إدارة باقات الخدمات المجمعة (CRUD) وربطها بالخدمات.
 */
class BundleController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $bundles = ServiceBundle::query()->with('services')->orderBy('name_ar')->get();

        return view('company.bundles.index', compact('bundles'));
    }

    public function create(Request $request, Company $company): View
    {
        return $this->form(new ServiceBundle(['is_active' => true]), $company);
    }

    public function edit(Request $request, Company $company, ServiceBundle $bundle): View
    {
        return $this->form($bundle->load('services'), $company);
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $bundle = new ServiceBundle;
        $this->persist($request, $bundle);

        return redirect()->route('company.bundles.index', ['company' => $company->slug])->with('status', 'تم إنشاء الباقة.');
    }

    public function update(Request $request, Company $company, ServiceBundle $bundle): RedirectResponse
    {
        $this->persist($request, $bundle);

        return redirect()->route('company.bundles.index', ['company' => $company->slug])->with('status', 'تم تحديث الباقة.');
    }

    public function destroy(Request $request, Company $company, ServiceBundle $bundle): RedirectResponse
    {
        app(AuditLogger::class)->log('deleted', 'bundles', 'حذف باقة: '.$bundle->name_ar, $bundle);
        $bundle->delete();

        return back()->with('status', 'تم حذف الباقة.');
    }

    protected function form(ServiceBundle $bundle, Company $company): View
    {
        $services = Service::query()->orderBy('name_ar')->get();

        return view('company.bundles.form', compact('bundle', 'services'));
    }

    protected function persist(Request $request, ServiceBundle $bundle): void
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['integer', 'exists:services,id'],
        ]);

        $bundle->fill([
            'company_id' => $bundle->company_id ?: app(TenantContext::class)->id(),
            'name_ar' => $data['name_ar'],
            'name_en' => $data['name_en'] ?? null,
            'price' => $data['price'],
            'is_active' => $request->boolean('is_active'),
        ])->save();

        $bundle->services()->sync(
            collect($data['service_ids'])->mapWithKeys(fn ($id) => [$id => ['quantity' => 1]])->all()
        );

        app(AuditLogger::class)->log($bundle->wasRecentlyCreated ? 'created' : 'updated', 'bundles', 'حفظ باقة: '.$bundle->name_ar, $bundle);
    }
}
