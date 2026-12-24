@extends('layouts.app')

@section('title', 'سلف الموظفين')
@section('subtitle', 'السلف والأقساط الشهرية')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('company.employees.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">الموظفون</a>
        @can('advances.create')
            <a href="{{ route('company.advances.create', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> سلفة جديدة</a>
        @endcan
    </div>

    <div class="card mt-4 overflow-hidden">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50">
                <tr>
                    <th class="table-th">الموظف</th>
                    <th class="table-th">المبلغ</th>
                    <th class="table-th">القسط</th>
                    <th class="table-th">المتبقي</th>
                    <th class="table-th">أول استقطاع</th>
                    <th class="table-th">الحالة</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse ($advances as $advance)
                    <tr>
                        <td class="table-td font-semibold">{{ $advance->employee?->name }}</td>
                        <td class="table-td">{{ number_format((float) $advance->amount, 2) }}</td>
                        <td class="table-td">{{ number_format((float) $advance->installment_amount, 2) }} × {{ $advance->installments_count }}</td>
                        <td class="table-td font-semibold text-rose-600">{{ number_format((float) $advance->remaining_amount, 2) }}</td>
                        <td class="table-td text-xs text-slate-500">{{ $advance->first_due_month }}</td>
                        <td class="table-td"><x-status-badge :status="$advance->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10"><x-empty title="لا توجد سلف" icon="hand-coins" /></td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-100 px-4 py-3">{{ $advances->links() }}</div>
    </div>
@endsection