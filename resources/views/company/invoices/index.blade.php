@extends('layouts.app')

@section('title', 'الفواتير')
@section('subtitle', 'سجل المبيعات والفواتير الضريبية')

@section('content')
    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat label="عدد الفواتير" :value="number_format($summary['count'])" icon="receipt-text" tone="teal" />
        <x-stat label="إجمالي المحصّل" :value="number_format($summary['total'], 2)" prefix="ر.س" icon="wallet" tone="indigo" />
        <x-stat label="متوسط الفاتورة" :value="number_format($summary['count'] ? $summary['total'] / $summary['count'] : 0, 2)" prefix="ر.س" icon="trending-up" tone="sky" />
    </div>

    <div class="card mt-4 p-4">
        <form method="GET" class="grid gap-3 md:grid-cols-12">
            <div class="md:col-span-4">
                <label class="label">بحث</label>
                <input type="text" name="search" value="{{ request('search') }}" class="input" placeholder="رقم الفاتورة أو العميل">
            </div>
            <div class="md:col-span-2">
                <label class="label">الحالة</label>
                <select name="status" class="input">
                    <option value="">الكل</option>
                    @foreach (['paid' => 'مدفوعة', 'partial' => 'جزئية', 'unpaid' => 'غير مدفوعة', 'cancelled' => 'ملغاة'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="label">الفرع</label>
                <select name="branch_id" class="input">
                    <option value="">كل الفروع</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="label">من تاريخ</label>
                <input type="date" name="from" value="{{ request('from') }}" class="input">
            </div>
            <div class="md:col-span-2">
                <label class="label">إلى تاريخ</label>
                <input type="date" name="to" value="{{ request('to') }}" class="input">
            </div>
            <div class="flex items-end md:col-span-12">
                <button type="submit" class="btn btn-primary">تصفية</button>
                <a href="{{ route('company.invoices.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost ms-2">تفريغ</a>
            </div>
        </form>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">الرقم</th>
                        <th class="table-th">التاريخ</th>
                        <th class="table-th">العميل</th>
                        <th class="table-th">الفرع</th>
                        <th class="table-th">الكاشير</th>
                        <th class="table-th">الإجمالي</th>
                        <th class="table-th">الحالة</th>
                        <th class="table-th"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 bg-white">
                    @forelse ($invoices as $invoice)
                        <tr class="hover:bg-slate-50/60">
                            <td class="table-td font-mono text-xs">
                                <a href="{{ route('company.invoices.show', ['company' => $currentCompany->slug, 'invoice' => $invoice]) }}" class="text-brand-600 hover:underline">{{ $invoice->number }}</a>
                            </td>
                            <td class="table-td text-xs text-slate-500">{{ optional($invoice->issued_at)->format('Y-m-d H:i') }}</td>
                            <td class="table-td">{{ $invoice->customer?->name ?? 'عميل عابر' }}</td>
                            <td class="table-td">{{ $invoice->branch?->name }}</td>
                            <td class="table-td text-xs text-slate-500">{{ $invoice->cashier?->name }}</td>
                            <td class="table-td font-semibold">{{ number_format((float) $invoice->total, 2) }}</td>
                            <td class="table-td"><x-status-badge :status="$invoice->status" /></td>
                            <td class="table-td">
                                <div class="flex items-center gap-1">
                                    <a href="{{ route('company.invoices.show', ['company' => $currentCompany->slug, 'invoice' => $invoice]) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-brand-600" title="عرض">
                                        <i data-lucide="eye" class="h-4 w-4"></i>
                                    </a>
                                    <a href="{{ route('company.invoices.print', ['company' => $currentCompany->slug, 'invoice' => $invoice]) }}" target="_blank" class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-brand-600" title="طباعة">
                                        <i data-lucide="printer" class="h-4 w-4"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10"><x-empty title="لا توجد فواتير" description="ابدأ بإصدار فاتورة من نقطة البيع." icon="receipt-text" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $invoices->links() }}</div>
    </div>
@endsection