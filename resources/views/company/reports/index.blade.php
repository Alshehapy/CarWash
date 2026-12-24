@extends('layouts.app')

@section('title', 'مركز التقارير')
@section('subtitle', 'قائمة الدخل والأداء التشغيلي')

@section('content')
    <div class="card p-4">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="label">من تاريخ</label>
                <input type="date" name="from" value="{{ $from }}" class="input">
            </div>
            <div>
                <label class="label">إلى تاريخ</label>
                <input type="date" name="to" value="{{ $to }}" class="input">
            </div>
            <button type="submit" class="btn btn-primary">تحديث التقرير</button>
            <a href="{{ route('company.reports.export', ['company' => $currentCompany->slug, 'from' => $from, 'to' => $to]) }}" class="btn btn-ghost">
                <i data-lucide="download" class="h-4 w-4"></i> تصدير المبيعات CSV
            </a>
        </form>
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="صافي الإيرادات" :value="number_format($revenue, 2)" prefix="ر.س" icon="wallet" tone="teal" hint="مبيعات + إيرادات متنوعة" />
        <x-stat label="تكلفة البضاعة المباعة" :value="number_format($cogs, 2)" prefix="ر.س" icon="package" tone="amber" hint="مواد مستهلكة + تجزئة" />
        <x-stat label="مجمل الربح" :value="number_format($grossProfit, 2)" prefix="ر.س" icon="trending-up" tone="indigo" />
        <x-stat label="صافي الربح" :value="number_format($netProfit, 2)" prefix="ر.س" icon="badge-dollar-sign" :tone="$netProfit >= 0 ? 'sky' : 'rose'" hint="بعد المصروفات التشغيلية" />
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div class="card p-5">
            <h2 class="font-bold text-slate-800">قائمة الدخل المختصرة</h2>
            <table class="mt-3 w-full text-sm">
                <tbody class="divide-y divide-slate-100">
                    <tr><td class="py-2 text-slate-500">إيرادات المبيعات</td><td class="py-2 text-left font-semibold">{{ number_format($salesTotal, 2) }}</td></tr>
                    <tr><td class="py-2 text-slate-500">إيرادات متنوعة</td><td class="py-2 text-left font-semibold">{{ number_format($incomeTotal, 2) }}</td></tr>
                    <tr class="bg-slate-50"><td class="py-2 px-2 font-semibold">صافي الإيرادات</td><td class="py-2 px-2 text-left font-bold">{{ number_format($revenue, 2) }}</td></tr>
                    <tr><td class="py-2 text-slate-500">تكلفة البضاعة المباعة</td><td class="py-2 text-left font-semibold text-rose-600">({{ number_format($cogs, 2) }})</td></tr>
                    <tr class="bg-slate-50"><td class="py-2 px-2 font-semibold">مجمل الربح</td><td class="py-2 px-2 text-left font-bold">{{ number_format($grossProfit, 2) }}</td></tr>
                    <tr><td class="py-2 text-slate-500">المصروفات التشغيلية</td><td class="py-2 text-left font-semibold text-rose-600">({{ number_format($opex, 2) }})</td></tr>
                    <tr><td class="py-2 ps-4 text-xs text-slate-400">مصروفات عامة</td><td class="py-2 text-left text-xs text-slate-500">{{ number_format($expenseTotal, 2) }}</td></tr>
                    <tr><td class="py-2 ps-4 text-xs text-slate-400">رواتب</td><td class="py-2 text-left text-xs text-slate-500">{{ number_format($payrollTotal, 2) }}</td></tr>
                    <tr><td class="py-2 ps-4 text-xs text-slate-400">عمولات</td><td class="py-2 text-left text-xs text-slate-500">{{ number_format($commissionTotal, 2) }}</td></tr>
                    <tr><td class="py-2 ps-4 text-xs text-slate-400">هالك</td><td class="py-2 text-left text-xs text-slate-500">{{ number_format($wastage, 2) }}</td></tr>
                    <tr class="border-t-2 border-slate-200 bg-brand-50"><td class="py-2 px-2 font-bold text-brand-800">صافي الربح التشغيلي</td><td class="py-2 px-2 text-left font-bold text-brand-800">{{ number_format($netProfit, 2) }}</td></tr>
                </tbody>
            </table>
        </div>

        <div class="card p-5">
            <h2 class="font-bold text-slate-800">مؤشرات إضافية</h2>
            <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-xl bg-slate-50 p-3"><p class="text-xs text-slate-400">عدد الفواتير</p><p class="mt-1 text-lg font-bold">{{ number_format($salesCount) }}</p></div>
                <div class="rounded-xl bg-slate-50 p-3"><p class="text-xs text-slate-400">ضريبة المخرجات</p><p class="mt-1 text-lg font-bold">{{ number_format($vatTotal, 2) }}</p></div>
                <div class="rounded-xl bg-slate-50 p-3"><p class="text-xs text-slate-400">إجمالي الخصومات</p><p class="mt-1 text-lg font-bold">{{ number_format($discountTotal, 2) }}</p></div>
                <div class="rounded-xl bg-slate-50 p-3"><p class="text-xs text-slate-400">استهلاك الجرد</p><p class="mt-1 text-lg font-bold">{{ number_format($countConsumption, 2) }}</p></div>
            </div>

            <h3 class="mt-5 text-sm font-bold text-slate-700">الأداء حسب الفرع</h3>
            <div class="mt-2 space-y-2">
                @forelse ($salesByBranch as $row)
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-600">{{ $row->branch?->name }} <span class="text-xs text-slate-400">({{ $row->invoices }} فاتورة)</span></span>
                        <span class="font-semibold">{{ number_format((float) $row->total, 2) }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">لا توجد بيانات.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div class="card p-5">
            <h2 class="font-bold text-slate-800">المبيعات حسب الخدمة</h2>
            <div class="mt-3 space-y-2">
                @forelse ($salesByService as $row)
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-600">{{ $row->service?->name_ar ?? '—' }}</span>
                        <span class="text-slate-400">{{ $row->sold }} ×</span>
                        <span class="font-semibold">{{ number_format((float) $row->revenue, 2) }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">لا توجد مبيعات.</p>
                @endforelse
            </div>
        </div>

        <div class="card p-5">
            <h2 class="font-bold text-slate-800">المصروفات حسب التصنيف</h2>
            <div class="mt-3 space-y-2">
                @forelse ($expensesByCategory as $row)
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-600">{{ $row->category?->name ?? 'غير مصنّف' }}</span>
                        <span class="font-semibold">{{ number_format((float) $row->total, 2) }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">لا توجد مصروفات.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection