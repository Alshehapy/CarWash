@extends('layouts.app')

@section('title', 'المخزون')
@section('subtitle', 'الجرد الدوري والصرف اليدوي وأرصدة الأصناف')

@section('content')
    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('company.items.index', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm">أصناف المخزون</a>
        <a href="{{ route('company.stock-issues.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">سندات الصرف</a>
        <a href="{{ route('company.stock-counts.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">الجرد الدوري</a>
        <a href="{{ route('company.purchases.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">المشتريات</a>
        <a href="{{ route('company.transfers.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">النقل بين الفروع</a>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat label="أصناف تحت الحد الأدنى" :value="$lowStock" icon="alert-triangle" tone="rose" hint="تحتاج إعادة طلب" />
        <x-stat label="قيمة المخزون" :value="number_format($stockValue, 2)" prefix="ر.س" icon="package" tone="teal" hint="بتكلفة المتوسط المرجح" />
        <x-stat label="إجمالي الأصناف" :value="$items->count()" icon="boxes" tone="indigo" />
    </div>

    <div class="card mt-4 flex flex-wrap items-center justify-between gap-3 p-4">
        <form method="GET" class="flex items-center gap-2">
            <label class="text-sm text-slate-500">الموقع:</label>
            <select name="branch" class="input w-52" onchange="this.form.submit()">
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected($branchId === $branch->id)>{{ $branch->name }} ({{ $branch->type === 'warehouse' ? 'مستودع' : 'فرع' }})</option>
                @endforeach
            </select>
        </form>
        <span class="badge bg-slate-100 text-slate-600">آخر الحركات</span>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">الكود</th>
                        <th class="table-th">الصنف</th>
                        <th class="table-th">التصنيف</th>
                        <th class="table-th">الرصيد</th>
                        <th class="table-th">حد الطلب</th>
                        <th class="table-th">متوسط التكلفة</th>
                        <th class="table-th">قيمة الرصيد</th>
                        <th class="table-th">الحالة</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 bg-white">
                    @foreach ($items as $item)
                        @php
                            $balance = $item->stockBalances->first();
                            $qty = (float) optional($balance)->quantity;
                            $avg = (float) optional($balance)->avg_cost;
                            $isLow = $item->item_class !== 'retail' && $qty <= (float) $item->min_stock;
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="table-td font-mono text-xs text-slate-500">{{ $item->code }}</td>
                            <td class="table-td font-semibold text-slate-700">{{ $item->name_ar }}
                                @if ($item->is_diluted)<span class="badge ms-1 bg-sky-50 text-sky-600">مركّز</span>@endif
                            </td>
                            <td class="table-td text-xs text-slate-500">
                                @if ($item->item_class === 'main') مادة رئيسية
                                @elseif ($item->item_class === 'simple') عهدة بسيطة
                                @else منتج تجزئة @endif
                            </td>
                            <td class="table-td font-semibold">{{ number_format($qty, 3) }}</td>
                            <td class="table-td text-slate-400">{{ number_format((float) $item->min_stock, 2) }}</td>
                            <td class="table-td">{{ number_format($avg, 2) }}</td>
                            <td class="table-td">{{ number_format($qty * $avg, 2) }}</td>
                            <td class="table-td">
                                @if ($isLow)
                                    <span class="badge bg-rose-50 text-rose-600 ring-1 ring-rose-100">منخفض</span>
                                @else
                                    <span class="badge bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">جيد</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-bold text-slate-800">آخر حركات المخزون</h3></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">الصنف</th>
                        <th class="table-th">النوع</th>
                        <th class="table-th">الكمية</th>
                        <th class="table-th">الرصيد بعد</th>
                        <th class="table-th">التاريخ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($recentMovements as $movement)
                        <tr>
                            <td class="table-td">{{ $movement->item?->name_ar }}</td>
                            <td class="table-td text-xs text-slate-500">{{ $movement->type }}</td>
                            <td class="table-td font-semibold {{ (float) $movement->quantity >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ number_format((float) $movement->quantity, 3) }}</td>
                            <td class="table-td">{{ number_format((float) $movement->balance_after, 3) }}</td>
                            <td class="table-td text-xs text-slate-400">{{ $movement->occurred_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8"><x-empty title="لا توجد حركات" icon="package" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection