<?php

namespace App\Http\Controllers;

use App\Models\Commission;
use App\Models\Company;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * اعتماد عمولات الفنيين لتُضاف إلى مسير الرواتب.
 */
class CommissionController extends Controller
{
    public function approve(Request $request, Company $company, Commission $commission): RedirectResponse
    {
        if ($commission->status !== 'pending') {
            return back()->withErrors(['commission' => 'لا يمكن اعتماد هذه العمولة.']);
        }

        $commission->update(['status' => 'approved']);
        app(AuditLogger::class)->log('commission_approved', 'commissions', 'اعتماد عمولة #'.$commission->id, $commission);

        return back()->with('status', 'تم اعتماد العمولة.');
    }
}
