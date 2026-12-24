@extends('layouts.app')

@section('title', 'سند جرد #'.$stockCount->id)
@section('subtitle', $stockCount->branch?->name.' · '.$stockCount->count_date->format('Y-m-d'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('company.stock-counts.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">رجوع</a>
        @if (! $stockCount->isPosted())
            @can('inventory.post')
                <form method="POST" action="{{ route('company.stock-counts.post', ['company' => $currentCompany->slug, 'stockCount' => $stockCount]) }}" onsubmit="return confirm('ترحيل الجرد وتحديث الأرصدة؟')">
                    @csrf
                    <button class="btn btn-primary btn-sm"><i data-lucide="check-circle-2" class="h-4 w-4"></i> ترحيل الجرد</button>
                </form>
            @endcan
        @else
            <x-status-badge :status="$stockCount->status" />
        @endif
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">الصنف</th>
                        <th class="table-th">المتوقع</th>
                        <th class="table-th">المعدود</th>
                        <th class="table-th">الفارق</th>
                        <th class="table-th">قيمة الفارق</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($stockCount->items as $line)
                        <tr>
                            <td class="table-td font-semibold">{{ $line->item?->name_ar }}</td>
                            <td class="table-td">{{ number_format((float) $line->expected_qty, 3) }}</td>
                            <td class="table-td">{{ number_format((float) $line->counted_qty, 3) }}</td>
                            <td class="table-td font-semibold {{ (float) $line->diff_qty < 0 ? 'text-rose-600' : ((float) $line->diff_qty > 0 ? 'text-emerald-600' : 'text-slate-400') }}">{{ number_format((float) $line->diff_qty, 3) }}</td>
                            <td class="table-td">{{ number_format((float) $line->diff_value, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10"><x-empty title="لا توجد سطور" icon="clipboard-list" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($stockCount->notes)
        <div class="card mt-4 p-4 text-sm text-slate-600">{{ $stockCount->notes }}</div>
    @endif
@endsection