@extends('layouts.app')

@section('title', 'أصناف المخزون')
@section('subtitle', 'المواد الرئيسية والعُهد ومنتجات التجزئة')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex gap-2">
            <a href="{{ route('company.inventory.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">الأرصدة</a>
            <a href="{{ route('company.stock-issues.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">سندات الصرف</a>
            <a href="{{ route('company.stock-counts.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">الجرد الدوري</a>
            <a href="{{ route('company.purchases.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">المشتريات</a>
        </div>
        @can('inventory.create')
            <a href="{{ route('company.items.create', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> صنف جديد</a>
        @endcan
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">الكود</th>
                        <th class="table-th">الصنف</th>
                        <th class="table-th">التصنيف</th>
                        <th class="table-th">الوحدة</th>
                        <th class="table-th">حد الطلب</th>
                        <th class="table-th">التكلفة</th>
                        <th class="table-th">سعر البيع</th>
                        <th class="table-th">الحالة</th>
                        <th class="table-th"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 bg-white">
                    @forelse ($items as $item)
                        <tr>
                            <td class="table-td font-mono text-xs text-slate-500">{{ $item->code }}</td>
                            <td class="table-td font-semibold">{{ $item->name_ar }}</td>
                            <td class="table-td text-xs">{{ ['main' => 'مادة رئيسية', 'simple' => 'عهدة', 'retail' => 'تجزئة'][$item->item_class] ?? $item->item_class }}</td>
                            <td class="table-td text-xs text-slate-500">{{ $item->unit?->name }}</td>
                            <td class="table-td">{{ number_format((float) $item->min_stock, 2) }}</td>
                            <td class="table-td">{{ number_format((float) $item->cost_price, 2) }}</td>
                            <td class="table-td">{{ number_format((float) $item->sale_price, 2) }}</td>
                            <td class="table-td">@if($item->is_active)<span class="badge bg-emerald-50 text-emerald-600">نشط</span>@else<span class="badge bg-slate-100 text-slate-500">موقوف</span>@endif</td>
                            <td class="table-td">
                                <div class="flex items-center gap-1">
                                    @can('inventory.update')
                                        <a href="{{ route('company.items.edit', ['company' => $currentCompany->slug, 'item' => $item]) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-brand-600"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                                    @endcan
                                    @can('inventory.delete')
                                        <form method="POST" action="{{ route('company.items.destroy', ['company' => $currentCompany->slug, 'item' => $item]) }}" onsubmit="return confirm('حذف الصنف؟')">
                                            @csrf @method('DELETE')
                                            <button class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-10"><x-empty title="لا توجد أصناف" icon="package" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection