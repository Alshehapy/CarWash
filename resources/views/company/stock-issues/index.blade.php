@extends('layouts.app')

@section('title', 'سندات صرف المواد')
@section('subtitle', 'الصرف التشغيلي والهالك')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('company.inventory.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">الأرصدة</a>
        @can('inventory.issue')
            <a href="{{ route('company.stock-issues.create', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> صرف جديد</a>
        @endcan
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">التاريخ</th>
                        <th class="table-th">الصنف</th>
                        <th class="table-th">الفرع</th>
                        <th class="table-th">الكمية</th>
                        <th class="table-th">النوع</th>
                        <th class="table-th">المستلم</th>
                        <th class="table-th">الصارف</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($issues as $issue)
                        <tr>
                            <td class="table-td text-xs text-slate-500">{{ $issue->issued_at?->format('Y-m-d H:i') }}</td>
                            <td class="table-td font-semibold">{{ $issue->item?->name_ar }}</td>
                            <td class="table-td">{{ $issue->branch?->name }}</td>
                            <td class="table-td">{{ number_format((float) $issue->quantity, 3) }}</td>
                            <td class="table-td">@if($issue->issue_type === 'waste')<span class="badge bg-rose-50 text-rose-600">هالك</span>@else<span class="badge bg-sky-50 text-sky-600">تشغيلي</span>@endif</td>
                            <td class="table-td text-xs text-slate-500">{{ $issue->receiver?->name ?? '—' }}</td>
                            <td class="table-td text-xs text-slate-500">{{ $issue->issuedBy?->name }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10"><x-empty title="لا توجد سندات صرف" icon="package-minus" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $issues->links() }}</div>
    </div>
@endsection