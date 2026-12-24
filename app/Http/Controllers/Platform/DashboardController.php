<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\View\View;

/**
 * لوحة المنصة: إحصائيات الشركات والمستخدمين والفواتير والإيرادات،
 * ومقارنة إيرادات الشركات.
 */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $companies = Company::query()->latest()->get();

        $stats = [
            'companies' => $companies->count(),
            'active' => $companies->where('status', 'active')->count(),
            'trial' => $companies->where('status', 'trial')->count(),
            'suspended' => $companies->where('status', 'suspended')->count(),
            'users' => User::query()->count(),
            'invoices' => Invoice::query()->count(),
            'revenue' => (float) Invoice::query()->where('status', 'paid')->sum('total'),
            'bookings' => Booking::query()->count(),
            'open_tickets' => SupportTicket::query()->where('status', 'open')->count(),
        ];

        $revenueByCompany = Company::query()
            ->withSum(['invoices as revenue' => fn ($query) => $query->where('status', 'paid')], 'total')
            ->orderByDesc('revenue')
            ->limit(6)
            ->get();

        return view('platform.dashboard', compact('stats', 'companies', 'revenueByCompany'));
    }
}
