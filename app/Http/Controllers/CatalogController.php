<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Service;
use App\Models\ServiceBundle;
use App\Models\SubscriptionPlan;
use App\Models\VehicleClass;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * عرض مصفوفة أسعار الخدمات حسب فئة السيارة، مع الباقات وخطط الاشتراك.
 * (العمليات الإدارية في ServiceController/BundleController/PlanController).
 */
class CatalogController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $branchId = (int) ($request->query('branch')
            ?? $request->user()->default_branch_id);

        $classes = VehicleClass::query()->orderBy('sort_order')->get();

        $services = Service::query()
            ->with(['category', 'prices'])
            ->orderBy('category_id')
            ->orderBy('name_ar')
            ->get();

        $bundles = ServiceBundle::query()->with('services')->get();

        $plans = SubscriptionPlan::query()->with('services')->get();

        return view('company.catalog.index', compact('classes', 'services', 'bundles', 'plans', 'branchId'));
    }
}
