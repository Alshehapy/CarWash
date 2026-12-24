@extends('layouts.app')

@section('title', 'النقل بين الفروع')
@section('subtitle', 'أوامر النقل الداخلي للمخزون')

@section('content')
    <div class="flex justify-end">
        @can('transfers.create')
            <a href="{{ route('company.transfers.create', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> أمر نقل</a>
        @endcan
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">الرقم</th>
                        <th class="table-th">من</th>
                        <th class="table-th">إلى</th>
                        <th class="table-th">الأصناف</th>
                        <th class="table-th">الحالة</th>
                        <th class="table-th"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($transfers as $transfer)
                        <tr>
                            <td class="table-td font-mono text-xs">{{ $transfer->transfer_number }}</td>
                            <td class="table-td">{{ $transfer->fromBranch?->name }}</td>
                            <td class="table-td">{{ $transfer->toBranch?->name }}</td>
                            <td class="table-td">{{ $transfer->items_count }}</td>
                            <td class="table-td"><x-status-badge :status="$transfer->status" /></td>
                            <td class="table-td"><a href="{{ route('company.transfers.show', ['company' => $currentCompany->slug, 'transfer' => $transfer]) }}" class="btn btn-ghost btn-sm">عرض</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10"><x-empty title="لا توجد أوامر نقل" icon="arrow-left-right" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $transfers->links() }}</div>
    </div>
@endsection