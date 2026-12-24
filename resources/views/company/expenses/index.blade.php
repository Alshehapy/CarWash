@extends('layouts.app')

@section('title', 'المصروفات')
@section('subtitle', 'سندات الصرف والمصروفات التشغيلية')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-2">
        <x-stat label="مصروفات الشهر" :value="number_format($total, 2)" prefix="ر.س" icon="receipt" tone="rose" />
        <div class="flex gap-2">
            <a href="{{ route('company.incomes.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">الإيرادات المتنوعة</a>
            @can('expenses.create')
                <a href="{{ route('company.expenses.create', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> مصروف جديد</a>
            @endcan
        </div>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">السند</th>
                        <th class="table-th">التاريخ</th>
                        <th class="table-th">التصنيف</th>
                        <th class="table-th">البيان</th>
                        <th class="table-th">الفرع</th>
                        <th class="table-th">المبلغ</th>
                        <th class="table-th">الحالة</th>
                        <th class="table-th"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($expenses as $expense)
                        <tr>
                            <td class="table-td font-mono text-xs">{{ $expense->voucher_no }}</td>
                            <td class="table-td text-xs text-slate-500">{{ $expense->expense_date->format('Y-m-d') }}</td>
                            <td class="table-td text-xs">{{ $expense->category?->name ?? '—' }}</td>
                            <td class="table-td">{{ $expense->description }}</td>
                            <td class="table-td text-xs text-slate-500">{{ $expense->branch?->name ?? '—' }}</td>
                            <td class="table-td font-semibold">{{ number_format((float) $expense->amount, 2) }}</td>
                            <td class="table-td"><x-status-badge :status="$expense->status" /></td>
                            <td class="table-td">
                                @can('expenses.delete')
                                    <form method="POST" action="{{ route('company.expenses.destroy', ['company' => $currentCompany->slug, 'expense' => $expense]) }}" onsubmit="return confirm('حذف المصروف؟')">
                                        @csrf @method('DELETE')
                                        <button class="text-slate-300 hover:text-rose-500"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10"><x-empty title="لا توجد مصروفات" icon="receipt" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $expenses->links() }}</div>
    </div>
@endsection