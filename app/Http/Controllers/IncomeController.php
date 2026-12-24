<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Income;
use App\Services\Accounting\PeriodGuard;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * الإيرادات المتنوعة خارج مبيعات الكاشير مع ترقيم سندات القبض.
 */
class IncomeController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $incomes = Income::query()->with('branch')->latest('income_date')->paginate(20);
        $total = (float) Income::query()->whereBetween('income_date', [now()->startOfMonth()->toDateString(), now()->toDateString()])->sum('amount');

        return view('company.incomes.index', compact('incomes', 'total'));
    }

    public function create(Request $request, Company $company): View
    {
        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get();

        return view('company.incomes.create', compact('branches'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'income_date' => ['required', 'date'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:1000'],
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        app(PeriodGuard::class)->assertOpen($company->id, $data['income_date']);

        $income = Income::create([
            'company_id' => $company->id,
            'branch_id' => $data['branch_id'] ?? null,
            'income_date' => $data['income_date'],
            'voucher_no' => 'INC-'.now()->year.'-'.str_pad((string) (Income::query()->count() + 1), 5, '0', STR_PAD_LEFT),
            'category' => $data['category'] ?? null,
            'description' => $data['description'],
            'amount' => $data['amount'],
            'created_by' => $request->user()->id,
        ]);

        app(AuditLogger::class)->log('income_created', 'incomes', 'سند قبض '.$income->voucher_no, $income);

        return redirect()->route('company.incomes.index', ['company' => $company->slug])->with('status', 'تم تسجيل الإيراد.');
    }

    public function destroy(Request $request, Company $company, Income $income): RedirectResponse
    {
        app(AuditLogger::class)->log('income_deleted', 'incomes', 'حذف سند '.$income->voucher_no, $income);
        $income->delete();

        return back()->with('status', 'تم حذف الإيراد.');
    }
}
