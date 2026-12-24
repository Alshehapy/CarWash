<?php

namespace App\Http\Controllers;

use App\Models\Advance;
use App\Models\Company;
use App\Models\Employee;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * المتحكم في سلف الموظفين:
 * عرض السلف وإنشاء سلفة مع توليد جدول أقساطها الشهرية تلقائيًا.
 */
class AdvanceController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $advances = Advance::query()
            ->with(['employee', 'installments'])
            ->latest()
            ->paginate(20);

        return view('company.advances.index', compact('advances'));
    }

    public function create(Request $request, Company $company): View
    {
        $employees = Employee::query()->where('is_active', true)->orderBy('name')->get();

        return view('company.advances.create', compact('employees'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'installments_count' => ['required', 'integer', 'min:1', 'max:24'],
            'first_due_month' => ['required', 'date_format:Y-m'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($data, $company): void {
            $amount = (float) $data['amount'];
            $count = (int) $data['installments_count'];
            $base = round($amount / $count, 2);

            $advance = Advance::create([
                'company_id' => $company->id,
                'employee_id' => $data['employee_id'],
                'amount' => $amount,
                'installments_count' => $count,
                'installment_amount' => $base,
                'first_due_month' => $data['first_due_month'],
                'remaining_amount' => $amount,
                'status' => 'active',
                'notes' => $data['notes'] ?? null,
            ]);

            $remaining = $amount;
            $month = Carbon::createFromFormat('Y-m', $data['first_due_month'])->startOfMonth();

            for ($i = 0; $i < $count; $i++) {
                $isLast = $i === $count - 1;
                $due = $isLast ? round($remaining, 2) : $base;

                $advance->installments()->create([
                    'due_month' => $month->format('Y-m'),
                    'amount' => $due,
                    'status' => 'due',
                ]);

                $remaining = round($remaining - $due, 2);
                $month->addMonth();
            }

            app(AuditLogger::class)->log('advance_created', 'hr', 'سلفة للموظف #'.$advance->employee_id, $advance);
        });

        return redirect()->route('company.advances.index', ['company' => $company->slug])->with('status', 'تم تسجيل السلفة وتوليد الأقساط.');
    }
}
