<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * عارض سجل التدقيق (Audit Trail) مع تصفية حسب الوحدة/المستخدم/التاريخ.
 */
class AuditLogController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $query = AuditLog::query()->with('user')->latest();

        if ($module = $request->query('module')) {
            $query->where('module', $module);
        }

        if ($userId = $request->query('user_id')) {
            $query->where('user_id', $userId);
        }

        if ($from = $request->query('from')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->query('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $logs = $query->paginate(30)->withQueryString();

        $modules = AuditLog::query()->select('module')->whereNotNull('module')->distinct()->orderBy('module')->pluck('module');
        $users = $company->users()->orderBy('name')->get(['id', 'name']);

        return view('company.audit.index', compact('logs', 'modules', 'users'));
    }
}
