@extends('layouts.app')

@section('title', 'تعديل مسير راتب')
@section('subtitle', $payslip->employee?->name.' · '.$payslip->period_start->format('Y-m-d').' ← '.$payslip->period_end->format('Y-m-d'))

@section('content')
    <form method="POST" action="{{ route('company.payroll.update', ['company' => $currentCompany->slug, 'payslip' => $payslip]) }}" class="grid gap-4 lg:grid-cols-3">
        @csrf
        @method('PUT')

        <div class="card p-5 lg:col-span-2">
            <h2 class="mb-4 font-bold text-slate-800">مكونات الراتب</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl bg-slate-50 p-3">
                    <p class="text-xs text-slate-400">الراتب الأساسي</p>
                    <p class="mt-1 text-lg font-bold">{{ number_format((float) $payslip->base_amount, 2) }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3">
                    <p class="text-xs text-slate-400">العمولات المعتمدة</p>
                    <p class="mt-1 text-lg font-bold text-emerald-600">{{ number_format((float) $payslip->commissions, 2) }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3">
                    <p class="text-xs text-slate-400">أقساط السلف</p>
                    <p class="mt-1 text-lg font-bold text-rose-600">{{ number_format((float) $payslip->advance_deductions, 2) }}</p>
                </div>
                <div>
                    <label class="label">المكافآت</label>
                    <input type="number" step="0.01" min="0" name="bonuses" value="{{ old('bonuses', $payslip->bonuses) }}" class="input">
                </div>
                <div>
                    <label class="label">خصومات أخرى</label>
                    <input type="number" step="0.01" min="0" name="other_deductions" value="{{ old('other_deductions', $payslip->other_deductions) }}" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="label">ملاحظات</label>
                    <textarea name="notes" rows="2" class="input">{{ old('notes', $payslip->notes) }}</textarea>
                </div>
            </div>

            <div class="mt-4 rounded-xl border border-brand-200 bg-brand-50 p-3 text-sm text-brand-800">
                الصافي الحالي: <span class="font-bold">{{ number_format((float) $payslip->net_amount, 2) }}</span> ر.س — سيُعاد حسابه عند الحفظ.
            </div>
        </div>

        <div class="space-y-4">
            <button type="submit" class="btn btn-primary w-full py-3">حفظ التعديلات</button>
            <a href="{{ route('company.payroll.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost w-full">رجوع</a>
        </div>
    </form>
@endsection