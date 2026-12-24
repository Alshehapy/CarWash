<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\Accounting\PeriodGuard;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * سندات المصروفات: عرض/إنشاء/حذف مع تصنيفاتها، وترقيم السندات.
 * يمنع الإنشاء داخل فترة محاسبية مقفلة.
 */
class ExpenseController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $query = Expense::query()->with(['branch', 'category'])->latest('expense_date');

        if ($request->query('category_id')) {
            $query->where('category_id', $request->query('category_id'));
        }

        $expenses = $query->paginate(20)->withQueryString();
        $total = (float) Expense::query()->whereBetween('expense_date', [now()->startOfMonth()->toDateString(), now()->toDateString()])->sum('amount');

        return view('company.expenses.index', compact('expenses', 'total'));
    }

    public function create(Request $request, Company $company): View
    {
        $categories = ExpenseCategory::query()->orderBy('name')->get();
        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get();

        return view('company.expenses.create', compact('categories', 'branches'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:expense_categories,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'expense_date' => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:50'],
            'description' => ['required', 'string', 'max:1000'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'is_recurring' => ['nullable', 'boolean'],
            'recurrence' => ['nullable', 'in:days,monthly,yearly'],
        ]);

        app(PeriodGuard::class)->assertOpen($company->id, $data['expense_date']);

        $paid = (float) ($data['paid_amount'] ?? $data['amount']);
        $status = $paid <= 0 ? 'unpaid' : ($paid + 0.01 >= (float) $data['amount'] ? 'paid' : 'partial');

        $expense = Expense::create([
            'company_id' => $company->id,
            'branch_id' => $data['branch_id'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'expense_date' => $data['expense_date'],
            'voucher_no' => 'EXP-'.now()->year.'-'.str_pad((string) (Expense::query()->count() + 1), 5, '0', STR_PAD_LEFT),
            'reference_no' => $data['reference_no'] ?? null,
            'description' => $data['description'],
            'amount' => $data['amount'],
            'paid_amount' => $paid,
            'status' => $status,
            'is_recurring' => $request->boolean('is_recurring'),
            'recurrence' => $data['recurrence'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        app(AuditLogger::class)->log('expense_created', 'expenses', 'سند صرف '.$expense->voucher_no, $expense);

        return redirect()->route('company.expenses.index', ['company' => $company->slug])->with('status', 'تم تسجيل المصروف.');
    }

    public function destroy(Request $request, Company $company, Expense $expense): RedirectResponse
    {
        app(AuditLogger::class)->log('expense_deleted', 'expenses', 'حذف سند '.$expense->voucher_no, $expense);
        $expense->delete();

        return back()->with('status', 'تم حذف المصروف.');
    }
}
