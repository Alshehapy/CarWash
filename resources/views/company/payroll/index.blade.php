@extends('layouts.app')

@section('title', 'الرواتب والعمولات')
@section('subtitle', 'توليد المسيرات واعتمادها وصرفها')

@section('content')
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card p-5 lg:col-span-2">
            <h2 class="font-bold text-slate-800">توليد مسير رواتب</h2>
            <p class="text-xs text-slate-400">يشمل الراتب الأساسي + العمولات المعتمدة − أقساط السلف المستحقة.</p>
            <form method="POST" action="{{ route('company.payroll.generate', ['company' => $currentCompany->slug]) }}" class="mt-4 grid gap-3 sm:grid-cols-3">
                @csrf
                <div>
                    <label class="label">من تاريخ</label>
                    <input type="date" name="period_start" value="{{ now()->startOfMonth()->toDateString() }}" class="input" required>
                </div>
                <div>
                    <label class="label">إلى تاريخ</label>
                    <input type="date" name="period_end" value="{{ now()->endOfMonth()->toDateString() }}" class="input" required>
                </div>
                <div class="flex items-end">
                    <button class="btn btn-primary w-full">توليد المسيرات</button>
                </div>
            </form>
        </div>
        <div class="card p-5">
            <h2 class="font-bold text-slate-800">روابط سريعة</h2>
            <div class="mt-3 space-y-2">
                <a href="{{ route('company.employees.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost w-full">الموظفون</a>
                <a href="{{ route('company.advances.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost w-full">السلف</a>
            </div>
        </div>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-slate-800">مسيرات الرواتب</h2></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">الموظف</th>
                        <th class="table-th">الفترة</th>
                        <th class="table-th">الأساسي</th>
                        <th class="table-th">عمولات</th>
                        <th class="table-th">سلف</th>
                        <th class="table-th">الصافي</th>
                        <th class="table-th">الحالة</th>
                        <th class="table-th"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($payslips as $payslip)
                        <tr>
                            <td class="table-td font-semibold">{{ $payslip->employee?->name }}</td>
                            <td class="table-td text-xs text-slate-500">{{ $payslip->period_start->format('Y-m-d') }} ← {{ $payslip->period_end->format('Y-m-d') }}</td>
                            <td class="table-td">{{ number_format((float) $payslip->base_amount, 2) }}</td>
                            <td class="table-td text-emerald-600">+{{ number_format((float) $payslip->commissions, 2) }}</td>
                            <td class="table-td text-rose-600">−{{ number_format((float) $payslip->advance_deductions, 2) }}</td>
                            <td class="table-td font-bold">{{ number_format((float) $payslip->net_amount, 2) }}</td>
                            <td class="table-td"><x-status-badge :status="$payslip->status" /></td>
                            <td class="table-td">
                                <div class="flex gap-1">
                                    @if ($payslip->status === 'draft')
                                        @can('payroll.update')
                                            <a href="{{ route('company.payroll.edit', ['company' => $currentCompany->slug, 'payslip' => $payslip]) }}" class="btn btn-ghost btn-sm">تعديل</a>
                                        @endcan
                                        @can('payroll.approve')
                                            <form method="POST" action="{{ route('company.payroll.approve', ['company' => $currentCompany->slug, 'payslip' => $payslip]) }}">@csrf<button class="btn btn-ghost btn-sm">اعتماد</button></form>
                                        @endcan
                                    @elseif (in_array($payslip->status, ['approved', 'partial']))
                                        @can('payroll.update')
                                            <form method="POST" action="{{ route('company.payroll.pay', ['company' => $currentCompany->slug, 'payslip' => $payslip]) }}">@csrf<button class="btn btn-primary btn-sm">صرف</button></form>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10"><x-empty title="لا توجد مسيرات" description="ولّد مسير الشهر الحالي من الأعلى." icon="hand-coins" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $payslips->links() }}</div>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-slate-800">عمولات بانتظار الاعتماد</h2></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <tbody class="divide-y divide-slate-50">
                    @forelse ($pendingCommissions as $commission)
                        <tr>
                            <td class="table-td">{{ $commission->employee?->name }}</td>
                            <td class="table-td text-xs text-slate-500">{{ $commission->invoiceItem?->service?->name_ar ?? $commission->invoiceItem?->name_snapshot ?? 'خدمة' }}</td>
                            <td class="table-td font-semibold">{{ number_format((float) $commission->amount, 2) }}</td>
                            <td class="table-td">
                                @can('commissions.approve')
                                    <form method="POST" action="{{ route('company.commissions.approve', ['company' => $currentCompany->slug, 'commission' => $commission]) }}">@csrf<button class="btn btn-ghost btn-sm">اعتماد</button></form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-slate-400">لا توجد عمولات معلقة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection