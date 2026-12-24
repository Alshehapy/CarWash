<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\CustomerSubscription;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * عرض اشتراكات العملاء وإحصائياتها (الفعالة، الزيارات المتبقية، الإيراد).
 */
class SubscriptionController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $plans = SubscriptionPlan::query()->with('services')->withCount('subscriptions')->get();

        $query = CustomerSubscription::query()->with(['customer', 'plan', 'vehicle'])->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $subscriptions = $query->paginate(20)->withQueryString();

        $stats = [
            'active' => CustomerSubscription::query()->where('status', 'active')->count(),
            'visits_left' => (int) CustomerSubscription::query()->where('status', 'active')
                ->selectRaw('SUM(visits_total - visits_used) as remaining_visits')->value('remaining_visits'),
            'revenue' => (float) CustomerSubscription::query()->sum('price_paid'),
        ];

        return view('company.subscriptions.index', compact('plans', 'subscriptions', 'stats'));
    }
}
