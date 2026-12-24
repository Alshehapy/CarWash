<?php

namespace App\Http\Controllers;

use App\Models\AccountingPeriod;
use App\Models\Company;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\PeriodSnapshot;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * المتحكم المحاسبي: عرض الفترات، إقفال شهر/سنة، وإعادة الفتح.
 * الإقفال يجمّد الحركات ويحفظ لقطة أرشيفية (Snapshot).
 */
class AccountingController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $periods = AccountingPeriod::query()->latest('year')->latest('month')->get()->keyBy(fn ($p) => $p->year.'-'.$p->month);

        $year = (int) ($request->query('year') ?? now()->year);
        $months = [];

        for ($m = 1; $m <= 12; $m++) {
            $period = $periods->get($year.'-'.$m);
            $months[] = [
                'month' => $m,
                'label' => Carbon::create($year, $m, 1)->translatedFormat('F'),
                'status' => $period?->status ?? 'open',
                'period' => $period,
                'revenue' => (float) Invoice::query()->where('type', 'sale')->where('status', 'paid')->whereYear('issued_at', $year)->whereMonth('issued_at', $m)->sum('total'),
                'expenses' => (float) Expense::query()->whereYear('expense_date', $year)->whereMonth('expense_date', $m)->sum('amount'),
            ];
        }

        $yearClosed = AccountingPeriod::query()->where('type', 'year')->where('year', $year)->where('status', 'closed')->exists();

        return view('company.accounting.index', compact('year', 'months', 'yearClosed'));
    }

    public function close(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        $type = empty($data['month']) ? 'year' : 'month';

        $period = AccountingPeriod::query()->firstOrCreate(
            ['company_id' => $company->id, 'type' => $type, 'year' => $data['year'], 'month' => $data['month'] ?? null],
            ['status' => 'open']
        );

        if ($period->status === 'closed') {
            return back()->withErrors(['period' => 'هذه الفترة مقفلة مسبقاً.']);
        }

        $invoiceQuery = Invoice::query()->where('type', 'sale')->where('status', 'paid')->whereYear('issued_at', $data['year']);
        $expenseQuery = Expense::query()->whereYear('expense_date', $data['year']);

        if ($type === 'month') {
            $invoiceQuery->whereMonth('issued_at', $data['month']);
            $expenseQuery->whereMonth('expense_date', $data['month']);
        }

        $period->update([
            'status' => 'closed',
            'closed_by' => $request->user()->id,
            'closed_at' => now(),
        ]);

        PeriodSnapshot::create([
            'accounting_period_id' => $period->id,
            'data' => [
                'year' => $data['year'],
                'month' => $data['month'] ?? null,
                'revenue' => (float) (clone $invoiceQuery)->sum('total'),
                'invoices' => (clone $invoiceQuery)->count(),
                'expenses' => (float) $expenseQuery->sum('amount'),
                'closed_by' => $request->user()->name,
                'closed_at' => now()->toIso8601String(),
            ],
        ]);

        app(AuditLogger::class)->log('period_closed', 'accounting', 'إقفال فترة '.$data['year'].($type === 'month' ? '-'.$data['month'] : ''));

        return back()->with('status', 'تم إقفال الفترة وحفظ لقطة أرشيفية.');
    }

    public function reopen(Request $request, Company $company, AccountingPeriod $period): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        if ($period->status !== 'closed') {
            return back()->withErrors(['period' => 'الفترة مفتوحة أصلاً.']);
        }

        $period->update([
            'status' => 'open',
            'reopened_by' => $request->user()->id,
            'reopen_reason' => $data['reason'],
        ]);

        app(AuditLogger::class)->log('period_reopened', 'accounting', 'إعادة فتح فترة #'.$period->id, $period);

        return back()->with('status', 'تم إعادة فتح الفترة.');
    }
}
