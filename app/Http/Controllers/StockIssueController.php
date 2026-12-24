<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Item;
use App\Models\StockIssue;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * صرف المواد/العهد للموظفين (تشغيلي أو هالك).
 * يخصم الرصيد فورًا عبر StockService ويسجل سند الصرف.
 */
class StockIssueController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $issues = StockIssue::query()
            ->with(['item', 'branch', 'receiver', 'issuedBy'])
            ->latest('issued_at')
            ->paginate(20);

        return view('company.stock-issues.index', compact('issues'));
    }

    public function create(Request $request, Company $company): View
    {
        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get();
        $items = Item::query()->where('is_active', true)->whereIn('item_class', ['main', 'simple'])->orderBy('name_ar')->get();
        $employees = Employee::query()->where('is_active', true)->orderBy('name')->get();

        return view('company.stock-issues.create', compact('branches', 'items', 'employees'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'issue_type' => ['required', 'in:operational,waste'],
            'receiver_employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'reason' => ['nullable', 'string', 'max:500'],
            'returned_old_qty' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($data['issue_type'] === 'waste' && blank($data['reason'] ?? null)) {
            return back()->withErrors(['reason' => 'سبب الهالك إلزامي.'])->withInput();
        }

        DB::transaction(function () use ($data, $company, $request): void {
            $branch = Branch::query()->findOrFail($data['branch_id']);
            $item = Item::query()->findOrFail($data['item_id']);

            $issue = StockIssue::create([
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'item_id' => $item->id,
                'quantity' => $data['quantity'],
                'issue_type' => $data['issue_type'],
                'receiver_employee_id' => $data['receiver_employee_id'] ?? null,
                'reason' => $data['reason'] ?? null,
                'returned_old_qty' => $data['returned_old_qty'] ?? null,
                'issued_by' => $request->user()->id,
                'issued_at' => now(),
            ]);

            app(StockService::class)->issue(
                $branch,
                $item,
                (float) $data['quantity'],
                $data['issue_type'] === 'waste' ? 'wastage' : 'issue_operational',
                $issue,
                $request->user(),
                ['notes' => $data['reason'] ?? null],
            );

            app(AuditLogger::class)->log('stock_issued', 'inventory', 'صرف '.$data['quantity'].' من '.$item->name_ar, $issue);
        });

        return redirect()->route('company.stock-issues.index', ['company' => $company->slug])->with('status', 'تم تسجيل الصرف وخصم الرصيد.');
    }
}
