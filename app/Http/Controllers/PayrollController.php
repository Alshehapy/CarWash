<?php

namespace App\Http\Controllers;

use App\Models\AdvanceInstallment;
use App\Models\Commission;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Payslip;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * الرواتب: عرض المسيرات، توليد مسير شهري (أساسي + عمولات − أقساط سلف)،
 * تعديل المكافآت/الخصومات، الاعتماد، ثم الصرف.
 */
class PayrollController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $payslips = Payslip::query()
            ->with('employee')
            ->latest('period_start')
            ->paginate(25);

        $pendingCommissions = Commission::query()
            ->with('employee', 'invoiceItem.service')
            ->where('status', 'pending')
            ->latest()
            ->limit(20)
            ->get();

        return view('company.payroll.index', compact('payslips', 'pendingCommissions'));
    }

    public function generate(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);

        $start = Carbon::parse($data['period_start'])->startOfDay();
        $end = Carbon::parse($data['period_end'])->endOfDay();
        $month = $start->format('Y-m');

        $created = 0;

        DB::transaction(function () use ($company, $start, $end, $month, &$created): void {
            $employees = Employee::query()->where('is_active', true)->get();

            foreach ($employees as $employee) {
                $exists = Payslip::query()
                    ->where('employee_id', $employee->id)
                    ->whereDate('period_start', $start->toDateString())
                    ->exists();

                if ($exists) {
                    continue;
                }

                $commissions = Commission::query()
                    ->where('employee_id', $employee->id)
                    ->where('status', 'approved')
                    ->whereBetween('created_at', [$start, $end])
                    ->get();

                $commissionTotal = (float) $commissions->sum('amount');

                $installments = AdvanceInstallment::query()
                    ->whereHas('advance', fn ($query) => $query->where('employee_id', $employee->id))
                    ->where('status', 'due')
                    ->where('due_month', '<=', $month)
                    ->get();

                $advanceTotal = (float) $installments->sum('amount');

                $base = (float) $employee->salary_amount;

                $payslip = Payslip::create([
                    'company_id' => $company->id,
                    'employee_id' => $employee->id,
                    'period_start' => $start->toDateString(),
                    'period_end' => $end->toDateString(),
                    'base_amount' => $base,
                    'bonuses' => 0,
                    'commissions' => $commissionTotal,
                    'advance_deductions' => $advanceTotal,
                    'other_deductions' => 0,
                    'net_amount' => round($base + $commissionTotal - $advanceTotal, 2),
                    'paid_amount' => 0,
                    'status' => 'draft',
                ]);

                foreach ($installments as $installment) {
                    $installment->update(['status' => 'deducted', 'payslip_id' => $payslip->id]);

                    $advance = $installment->advance;
                    $advance->remaining_amount = round(max(0, (float) $advance->remaining_amount - (float) $installment->amount), 2);
                    if ((float) $advance->remaining_amount <= 0) {
                        $advance->status = 'completed';
                    }
                    $advance->save();
                }

                Commission::query()->whereIn('id', $commissions->pluck('id'))->update(['status' => 'paid']);

                $created++;
            }

            app(AuditLogger::class)->log('payroll_generated', 'payroll', 'توليد مسير '.$month.' لعدد '.$created.' موظف');
        });

        return redirect()->route('company.payroll.index', ['company' => $company->slug])->with('status', 'تم توليد '.$created.' مسير راتب.');
    }

    public function approve(Request $request, Company $company, Payslip $payslip): RedirectResponse
    {
        if ($payslip->status !== 'draft') {
            return back()->withErrors(['payslip' => 'لا يمكن اعتماد هذا المسير.']);
        }

        $payslip->update(['status' => 'approved']);
        app(AuditLogger::class)->log('payroll_approved', 'payroll', 'اعتماد مسير #'.$payslip->id, $payslip);

        return back()->with('status', 'تم اعتماد المسير.');
    }

    public function pay(Request $request, Company $company, Payslip $payslip): RedirectResponse
    {
        if (! in_array($payslip->status, ['approved', 'partial'], true)) {
            return back()->withErrors(['payslip' => 'يجب اعتماد المسير قبل الدفع.']);
        }

        $payslip->update(['status' => 'paid', 'paid_amount' => $payslip->net_amount]);
        app(AuditLogger::class)->log('payroll_paid', 'payroll', 'صرف مسير #'.$payslip->id, $payslip);

        return back()->with('status', 'تم صرف المسير.');
    }

    public function edit(Request $request, Company $company, Payslip $payslip): View
    {
        if ($payslip->status !== 'draft') {
            abort(403, 'لا يمكن تعديل مسير غير مسودة.');
        }

        $payslip->load('employee');

        return view('company.payroll.edit', compact('payslip'));
    }

    public function update(Request $request, Company $company, Payslip $payslip): RedirectResponse
    {
        if ($payslip->status !== 'draft') {
            return back()->withErrors(['payslip' => 'لا يمكن تعديل مسير غير مسودة.']);
        }

        $data = $request->validate([
            'bonuses' => ['nullable', 'numeric', 'min:0'],
            'other_deductions' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $bonuses = (float) ($data['bonuses'] ?? 0);
        $other = (float) ($data['other_deductions'] ?? 0);

        $net = round(
            (float) $payslip->base_amount + $bonuses + (float) $payslip->commissions - (float) $payslip->advance_deductions - $other,
            2
        );

        $payslip->update([
            'bonuses' => $bonuses,
            'other_deductions' => $other,
            'net_amount' => $net,
            'notes' => $data['notes'] ?? null,
        ]);

        app(AuditLogger::class)->log('payroll_updated', 'payroll', 'تعديل مسير #'.$payslip->id, $payslip);

        return redirect()->route('company.payroll.index', ['company' => $company->slug])->with('status', 'تم تحديث المسير.');
    }
}
