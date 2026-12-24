@extends('layouts.app')

@section('title', 'فاتورة شراء '.$purchaseInvoice->number)

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('company.purchases.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">رجوع</a>
        <div class="flex gap-2">
            @if ($purchaseInvoice->status === 'draft')
                @can('purchases.post')
                    <form method="POST" action="{{ route('company.purchases.post', ['company' => $currentCompany->slug, 'purchaseInvoice' => $purchaseInvoice]) }}" onsubmit="return confirm('ترحيل الفاتورة وتحديث المخزون؟')">
                        @csrf
                        <button class="btn btn-primary btn-sm">ترحيل الفاتورة</button>
                    </form>
                @endcan
                @can('purchases.delete')
                    <form method="POST" action="{{ route('company.purchases.destroy', ['company' => $currentCompany->slug, 'purchaseInvoice' => $purchaseInvoice]) }}" onsubmit="return confirm('حذف المسودة؟')">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm">حذف</button>
                    </form>
                @endcan
            @else
                <x-status-badge :status="$purchaseInvoice->status" />
            @endif
        </div>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="card p-5 lg:col-span-2">
            <div class="grid gap-3 text-sm sm:grid-cols-2">
                <div><span class="text-slate-400">الرقم: </span><span class="font-mono">{{ $purchaseInvoice->number }}</span></div>
                <div><span class="text-slate-400">التاريخ: </span>{{ $purchaseInvoice->date->format('Y-m-d') }}</div>
                <div><span class="text-slate-400">المورد: </span>{{ $purchaseInvoice->supplier?->name ?? '—' }}</div>
                <div><span class="text-slate-400">الموقع: </span>{{ $purchaseInvoice->branch?->name }}</div>
            </div>

            <table class="mt-4 min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">الصنف</th>
                        <th class="table-th">الكمية</th>
                        <th class="table-th">سعر الوحدة</th>
                        <th class="table-th">الإجمالي</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach ($purchaseInvoice->items as $line)
                        <tr>
                            <td class="table-td">{{ $line->item?->name_ar }}</td>
                            <td class="table-td">{{ number_format((float) $line->quantity, 3) }}</td>
                            <td class="table-td">{{ number_format((float) $line->unit_cost, 2) }}</td>
                            <td class="table-td font-semibold">{{ number_format((float) $line->subtotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="card p-5">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-400">المجموع</dt><dd>{{ number_format((float) $purchaseInvoice->subtotal, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">الخصم</dt><dd>{{ number_format((float) $purchaseInvoice->discount_amount, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">الضريبة</dt><dd>{{ number_format((float) $purchaseInvoice->vat_amount, 2) }}</dd></div>
                <div class="flex justify-between border-t border-slate-100 pt-2 text-base font-bold"><dt>الإجمالي</dt><dd>{{ number_format((float) $purchaseInvoice->total, 2) }} ر.س</dd></div>
            </dl>
            <div class="mt-3 space-y-2 border-t border-slate-100 pt-3 text-sm">
                <div class="flex justify-between"><span class="text-slate-400">المدفوع</span><span class="font-semibold text-emerald-600">{{ number_format((float) $purchaseInvoice->paid_amount, 2) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-400">المتبقي</span><span class="font-semibold text-rose-600">{{ number_format(max(0, (float) $purchaseInvoice->total - (float) $purchaseInvoice->paid_amount), 2) }}</span></div>
            </div>

            @if ($purchaseInvoice->status === 'posted' && (float) $purchaseInvoice->paid_amount < (float) $purchaseInvoice->total)
                @can('purchases.update')
                    <form method="POST" action="{{ route('company.purchases.pay', ['company' => $currentCompany->slug, 'purchaseInvoice' => $purchaseInvoice]) }}" class="mt-4 space-y-2 rounded-xl bg-slate-50 p-3">
                        @csrf
                        <p class="text-xs font-semibold text-slate-600">تسجيل دفعة للمورد</p>
                        <input type="number" step="0.01" min="0.01" name="amount" class="input" placeholder="المبلغ" required>
                        <select name="method" class="input">
                            <option value="cash">نقدي</option>
                            <option value="bank_transfer">تحويل بنكي</option>
                        </select>
                        <button class="btn btn-primary btn-sm w-full">تسجيل الدفعة</button>
                    </form>
                @endcan
            @endif

            @if ($purchaseInvoice->notes)
                <p class="mt-4 rounded-lg bg-slate-50 p-3 text-xs text-slate-500">{{ $purchaseInvoice->notes }}</p>
            @endif
        </div>
    </div>
@endsection