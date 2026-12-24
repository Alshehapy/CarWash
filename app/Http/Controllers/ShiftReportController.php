<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * تقارير الورديات: المتوقع/المعلن/الفارق (عجز أو فائض) لكل كاشير.
 */
class ShiftReportController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $query = Shift::query()->with(['branch', 'user'])->latest('starts_at');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($branchId = $request->query('branch_id')) {
            $query->where('branch_id', $branchId);
        }

        if ($from = $request->query('from')) {
            $query->whereDate('starts_at', '>=', $from);
        }

        if ($to = $request->query('to')) {
            $query->whereDate('starts_at', '<=', $to);
        }

        $shifts = $query->paginate(20)->withQueryString();

        $stats = [
            'open' => Shift::query()->where('status', 'open')->count(),
            'closed' => Shift::query()->where('status', 'closed')->count(),
            'shortage' => (float) Shift::query()->where('difference', '<', 0)->sum('difference'),
            'surplus' => (float) Shift::query()->where('difference', '>', 0)->sum('difference'),
        ];

        $branches = $company->branches()->orderBy('name')->get();

        return view('company.shifts.index', compact('shifts', 'stats', 'branches'));
    }
}
