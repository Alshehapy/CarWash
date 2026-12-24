<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * لوحة تحكم الشركة: مؤشرات اليوم/الشهر، مسار المبيعات، أداء الفروع،
 * الخدمات الأكثر مبيعًا، تنبيهات المخزون، وأحدث الفواتير.
 * تُخفي البطاقات المالية لمن لا يملك dashboard.view_financials.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, Company $company): View
    {
        $user = $request->user();

        $today = now()->toDateString();
        $startOfMonth = now()->startOfMonth();

        $paidToday = Invoice::query()
            ->where('status', 'paid')
            ->whereDate('issued_at', $today);

        $revenueToday = (float) (clone $paidToday)->sum('total');
        $carsToday = (int) (clone $paidToday)->count();
        $profitToday = (float) (clone $paidToday)->sum(DB::raw('total - estimated_cost'));

        $revenueMonth = (float) Invoice::query()
            ->where('status', 'paid')
            ->whereBetween('issued_at', [$startOfMonth, now()])
            ->sum('total');

        $activeBookings = Booking::query()
            ->whereIn('status', ['pending', 'confirmed', 'in_progress'])
            ->whereDate('starts_at', $today)
            ->count();

        $newCustomers = Customer::query()
            ->whereBetween('created_at', [$startOfMonth, now()])
            ->count();

        $salesTrend = Invoice::query()
            ->selectRaw('DATE(issued_at) as day, SUM(total) as total, COUNT(*) as invoices')
            ->where('status', 'paid')
            ->where('issued_at', '>=', now()->subDays(6)->startOfDay())
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        $trendLabels = [];
        $trendValues = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $key = $date->toDateString();
            $trendLabels[] = $date->translatedFormat('D d/m');
            $trendValues[] = (float) ($salesTrend[$key]->total ?? 0);
        }

        $branchPerformance = Branch::query()
            ->where('type', 'branch')
            ->withSum(['invoices as month_total' => function ($query) use ($startOfMonth) {
                $query->where('status', 'paid')->where('issued_at', '>=', $startOfMonth);
            }], 'total')
            ->orderByDesc('month_total')
            ->get();

        $topServices = InvoiceItem::query()
            ->selectRaw('service_id, COUNT(*) as sold, SUM(invoice_items.subtotal) as revenue')
            ->whereNotNull('service_id')
            ->whereHas('invoice', function ($query) use ($startOfMonth) {
                $query->where('status', 'paid')->where('issued_at', '>=', $startOfMonth);
            })
            ->with('service')
            ->groupBy('service_id')
            ->orderByDesc('sold')
            ->limit(5)
            ->get();

        $lowStock = Item::query()
            ->whereIn('item_class', ['main', 'simple'])
            ->whereHas('stockBalances', function ($query) {
                $query->whereColumn('quantity', '<=', 'items.min_stock');
            })
            ->with(['stockBalances' => fn ($query) => $query->where('branch_id', $user->default_branch_id)])
            ->limit(6)
            ->get();

        $recentInvoices = Invoice::query()
            ->with(['customer', 'branch'])
            ->latest('issued_at')
            ->limit(8)
            ->get();

        $canViewFinancials = $user->can('dashboard.view_financials');

        return view('company.dashboard', compact(
            'company',
            'revenueToday',
            'carsToday',
            'profitToday',
            'revenueMonth',
            'activeBookings',
            'newCustomers',
            'trendLabels',
            'trendValues',
            'branchPerformance',
            'topServices',
            'lowStock',
            'recentInvoices',
            'canViewFinancials',
        ));
    }
}
