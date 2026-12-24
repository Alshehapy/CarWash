<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Payslip;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * إدارة الموظفين (CRUD) مع ملخص العمولات والسلف لكل موظف.
 * الحذف يتحول إلى تعطيل إن كانت للموظف رواتب/سلف.
 */
class EmployeeController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $employees = Employee::query()
            ->with('branch')
            ->withSum(['commissions as pending_total' => fn ($query) => $query->where('status', 'pending')], 'amount')
            ->withSum(['commissions as approved_total' => fn ($query) => $query->whereIn('status', ['approved', 'paid'])], 'amount')
            ->withSum(['advances as remaining_advances' => fn ($query) => $query->where('status', 'active')], 'remaining_amount')
            ->orderBy('name')
            ->get();

        $payslips = Payslip::query()
            ->with('employee')
            ->latest('period_start')
            ->limit(10)
            ->get();

        return view('company.employees.index', compact('employees', 'payslips'));
    }

    public function create(Request $request, Company $company): View
    {
        return $this->form(new Employee(['is_active' => true, 'salary_type' => 'monthly']), $company);
    }

    public function edit(Request $request, Company $company, Employee $employee): View
    {
        return $this->form($employee, $company);
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $this->persist($request, new Employee, $company);

        return redirect()->route('company.employees.index', ['company' => $company->slug])->with('status', 'تم إنشاء الموظف.');
    }

    public function update(Request $request, Company $company, Employee $employee): RedirectResponse
    {
        $this->persist($request, $employee, $company);

        return redirect()->route('company.employees.index', ['company' => $company->slug])->with('status', 'تم تحديث الموظف.');
    }

    public function destroy(Request $request, Company $company, Employee $employee): RedirectResponse
    {
        if ($employee->payslips()->exists() || $employee->advances()->exists()) {
            $employee->update(['is_active' => false]);

            return back()->with('status', 'تم تعطيل الموظف (له سجلات رواتب/سلف).');
        }

        app(AuditLogger::class)->log('employee_deleted', 'hr', 'حذف موظف: '.$employee->name, $employee);
        $employee->delete();

        return back()->with('status', 'تم حذف الموظف.');
    }

    protected function form(Employee $employee, Company $company): View
    {
        $branches = Branch::query()->orderBy('name')->get();
        $users = $company->users()->orderBy('name')->get();

        return view('company.employees.form', compact('employee', 'branches', 'users'));
    }

    protected function persist(Request $request, Employee $employee, Company $company): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'job_title' => ['nullable', 'string', 'max:50'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'national_id' => ['nullable', 'string', 'max:30'],
            'iqama_expiry' => ['nullable', 'date'],
            'hire_date' => ['nullable', 'date'],
            'salary_type' => ['required', 'in:hourly,daily,weekly,monthly'],
            'salary_amount' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $employee->fill([
            'company_id' => $employee->company_id ?: $company->id,
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'job_title' => $data['job_title'] ?? null,
            'branch_id' => $data['branch_id'] ?? null,
            'user_id' => $data['user_id'] ?? null,
            'national_id' => $data['national_id'] ?? null,
            'iqama_expiry' => $data['iqama_expiry'] ?? null,
            'hire_date' => $data['hire_date'] ?? null,
            'salary_type' => $data['salary_type'],
            'salary_amount' => $data['salary_amount'],
            'is_active' => $request->boolean('is_active'),
        ])->save();

        app(AuditLogger::class)->log($employee->wasRecentlyCreated ? 'employee_created' : 'employee_updated', 'hr', 'حفظ موظف: '.$employee->name, $employee);
    }
}
