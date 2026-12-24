@extends('layouts.app')

@section('title', 'فواتير الشراء')
@section('subtitle', 'المشتريات من الموردين وتحديث المخزون')

@section('content')
    <div class="flex items-center justify-between">
        <a href="{{ route('company.suppliers.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">الموردون</a>
        @can('purchases.create')
            <a href="{{ route('company.purchases.create', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> فاتورة شراء</a>
        @endcan
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">الرقم</th>
                        <th class="table-th">التاريخ</th>
                        <th class="table-th">المورد</th>
                        <th class="table-th">الموقع</th>
                        <th class="table-th">الإجمالي</th>
                        <th class="table-th">الحالة</th>
                        <th class="table-th"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($invoices as $invoice)
                        <tr>
                            <td class="table-td font-mono text-xs">{{ $invoice->number }}</td>
                            <td class="table-td text-xs text-slate-500">{{ $invoice->date->format('Y-m-d') }}</td>
                            <td class="table-td">{{ $invoice->supplier?->name ?? '—' }}</td>
                            <td class="table-td">{{ $invoice->branch?->name }}</td>
                            <td class="table-td font-semibold">{{ number_format((float) $invoice->total, 2) }}</td>
                            <td class="table-td"><x-status-badge :status="$invoice->status" /></td>
                            <td class="table-td"><a href="{{ route('company.purchases.show', ['company' => $currentCompany->slug, 'purchaseInvoice' => $invoice]) }}" class="btn btn-ghost btn-sm">عرض</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10"><x-empty title="لا توجد فواتير شراء" icon="truck" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $invoices->links() }}</div>
    </div>
@endsection