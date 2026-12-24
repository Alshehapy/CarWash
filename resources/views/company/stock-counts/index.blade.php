@extends('layouts.app')

@section('title', 'الجرد الدوري')
@section('subtitle', 'سندات الجرد واحتساب الاستهلاك')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('company.inventory.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">الأرصدة</a>
        @can('inventory.post')
            <a href="{{ route('company.stock-counts.create', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> جرد جديد</a>
        @endcan
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">التاريخ</th>
                        <th class="table-th">الفرع</th>
                        <th class="table-th">النوع</th>
                        <th class="table-th">الأصناف</th>
                        <th class="table-th">الحالة</th>
                        <th class="table-th">العدّ</th>
                        <th class="table-th"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($counts as $count)
                        <tr>
                            <td class="table-td text-xs text-slate-500">{{ $count->count_date->format('Y-m-d') }}</td>
                            <td class="table-td">{{ $count->branch?->name }}</td>
                            <td class="table-td text-xs">{{ ['opening' => 'افتتاحي', 'weekly' => 'أسبوعي', 'monthly' => 'شهري', 'surprise' => 'مفاجئ', 'year_end' => 'سنوي'][$count->type] ?? $count->type }}</td>
                            <td class="table-td">{{ $count->items_count }}</td>
                            <td class="table-td"><x-status-badge :status="$count->status" /></td>
                            <td class="table-td text-xs text-slate-500">{{ $count->countedBy?->name }}</td>
                            <td class="table-td"><a href="{{ route('company.stock-counts.show', ['company' => $currentCompany->slug, 'stockCount' => $count]) }}" class="btn btn-ghost btn-sm">عرض</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10"><x-empty title="لا توجد سندات جرد" icon="clipboard-list" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $counts->links() }}</div>
    </div>
@endsection