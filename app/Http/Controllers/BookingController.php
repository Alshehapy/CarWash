<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Company;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * إدارة الحجوزات: عرضها وتصفيتها وتحديث حالتها
 * (معلق/مؤكد/جارٍ/مكتمل/ملغى/لم يحضر).
 */
class BookingController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $query = Booking::query()->with(['branch', 'customer', 'vehicle', 'services.service']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($date = $request->query('date')) {
            $query->whereDate('starts_at', $date);
        }

        if ($branchId = $request->query('branch_id')) {
            $query->where('branch_id', $branchId);
        }

        $bookings = $query->orderByDesc('starts_at')->paginate(20)->withQueryString();

        $branches = Branch::query()->where('type', 'branch')->orderBy('name')->get();

        $stats = [
            'today' => Booking::query()->whereDate('starts_at', now()->toDateString())->count(),
            'pending' => Booking::query()->where('status', 'pending')->count(),
            'confirmed' => Booking::query()->where('status', 'confirmed')->count(),
        ];

        return view('company.bookings.index', compact('bookings', 'branches', 'stats'));
    }

    public function updateStatus(Request $request, Company $company, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,confirmed,in_progress,completed,cancelled,no_show'],
        ]);

        $booking->update(['status' => $data['status']]);

        app(AuditLogger::class)->log('booking_status', 'bookings', 'تحديث حالة حجز #'.$booking->id.' إلى '.$data['status'], $booking);

        return back()->with('status', 'تم تحديث حالة الحجز.');
    }
}
