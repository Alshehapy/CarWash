<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * إدارة الفروع والمستودعات (CRUD).
 * يمنع حذف فرع له فواتير/أرصدة ويحوّله إلى تعطيل بدلًا من ذلك.
 */
class BranchController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $branches = Branch::query()
            ->withCount(['invoices', 'users'])
            ->orderBy('name')
            ->get();

        return view('company.branches.index', compact('branches'));
    }

    public function create(Request $request, Company $company): View
    {
        return view('company.branches.form', ['branch' => new Branch(['type' => 'branch', 'is_active' => true, 'capacity' => 4])]);
    }

    public function edit(Request $request, Company $company, Branch $branch): View
    {
        return view('company.branches.form', compact('branch'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $this->persist($request, new Branch, $company);

        return redirect()->route('company.branches.index', ['company' => $company->slug])->with('status', 'تم إنشاء الفرع.');
    }

    public function update(Request $request, Company $company, Branch $branch): RedirectResponse
    {
        $this->persist($request, $branch, $company);

        return redirect()->route('company.branches.index', ['company' => $company->slug])->with('status', 'تم تحديث الفرع.');
    }

    public function destroy(Request $request, Company $company, Branch $branch): RedirectResponse
    {
        if ($branch->invoices()->exists() || $branch->stockBalances()->exists()) {
            $branch->update(['is_active' => false]);

            return back()->with('status', 'تم تعطيل الفرع (له فواتير أو أرصدة مخزون).');
        }

        app(AuditLogger::class)->log('branch_deleted', 'branches', 'حذف فرع: '.$branch->name, $branch);
        $branch->delete();

        return back()->with('status', 'تم حذف الفرع.');
    }

    protected function persist(Request $request, Branch $branch, Company $company): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:20', Rule::unique('branches', 'code')->where('company_id', $company->id)->ignore($branch->id)],
            'type' => ['required', 'in:branch,warehouse'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'capacity' => ['nullable', 'integer', 'min:0', 'max:999'],
            'invoice_prefix' => ['required', 'string', 'max:10'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $branch->fill([
            'company_id' => $branch->company_id ?: $company->id,
            'name' => $data['name'],
            'code' => strtoupper($data['code']),
            'type' => $data['type'],
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'capacity' => $data['capacity'] ?? 0,
            'invoice_prefix' => strtoupper($data['invoice_prefix']),
            'is_active' => $request->boolean('is_active'),
        ])->save();

        app(AuditLogger::class)->log($branch->wasRecentlyCreated ? 'branch_created' : 'branch_updated', 'branches', 'حفظ فرع: '.$branch->name, $branch);
    }
}
