@extends('layouts.app')

@section('title', 'الموظفون')
@section('subtitle', 'الموارد البشرية والعمولات والسلف')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div class="flex gap-2">
            <a href="{{ route('company.advances.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">السلف</a>
            <a href="{{ route('company.payroll.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">الرواتب</a>
        </div>
        @can('employees.create')
            <a href="{{ route('company.employees.create', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> موظف جديد</a>
        @endcan
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat label="عدد الموظفين" :value="$employees->count()" icon="contact" tone="teal" />
        <x-stat label="عمولات معلقة" :value="number_format($employees->sum('pending_total'), 2)" prefix="ر.س" icon="clock" tone="amber" />
        <x-stat label="سلف متبقية" :value="number_format($employees->sum('remaining_advances'), 2)" prefix="ر.س" icon="hand-coins" tone="rose" />
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-slate-800">سجل الموظفين</h2></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">الموظف</th>
                        <th class="table-th">المسمى</th>
                        <th class="table-th">الفرع</th>
                        <th class="table-th">الراتب</th>
                        <th class="table-th">عمولات معلقة</th>
                        <th class="table-th">عمولات معتمدة</th>
                        <th class="table-th">سلف متبقية</th>
                        <th class="table-th">الحالة</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 bg-white">
                    @foreach ($employees as $employee)
                        <tr class="hover:bg-slate-50/60">
                            <td class="table-td">
                                <div class="flex items-center gap-2">
                                    <span class="grid h-9 w-9 place-items-center rounded-full bg-brand-50 text-sm font-bold text-brand-700">{{ mb_substr($employee->name, 0, 1) }}</span>
                                    <span class="font-semibold text-slate-700">{{ $employee->name }}</span>
                                </div>
                            </td>
                            <td class="table-td text-slate-500">{{ $employee->job_title }}</td>
                            <td class="table-td text-slate-500">{{ $employee->branch?->name }}</td>
                            <td class="table-td">{{ number_format((float) $employee->salary_amount, 2) }}</td>
                            <td class="table-td font-semibold text-amber-600">{{ number_format((float) $employee->pending_total, 2) }}</td>
                            <td class="table-td font-semibold text-emerald-600">{{ number_format((float) $employee->approved_total, 2) }}</td>
                            <td class="table-td text-rose-600">{{ number_format((float) $employee->remaining_advances, 2) }}</td>
                            <td class="table-td">
                                @if ($employee->is_active)
                                    <span class="badge bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">على رأس العمل</span>
                                @else
                                    <span class="badge bg-slate-100 text-slate-500">موقوف</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-slate-800">آخر مسيرات الرواتب</h2></div>
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50">
                <tr>
                    <th class="table-th">الموظف</th>
                    <th class="table-th">الفترة</th>
                    <th class="table-th">الصافي</th>
                    <th class="table-th">المدفوع</th>
                    <th class="table-th">الحالة</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse ($payslips as $payslip)
                    <tr>
                        <td class="table-td">{{ $payslip->employee?->name }}</td>
                        <td class="table-td text-xs text-slate-500">{{ $payslip->period_start->format('Y-m-d') }} ← {{ $payslip->period_end->format('Y-m-d') }}</td>
                        <td class="table-td font-semibold">{{ number_format((float) $payslip->net_amount, 2) }}</td>
                        <td class="table-td">{{ number_format((float) $payslip->paid_amount, 2) }}</td>
                        <td class="table-td"><x-status-badge :status="$payslip->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8"><x-empty title="لا توجد مسيرات رواتب" description="سيتم إنشاؤها عند اعتماد الرواتب." icon="wallet" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection