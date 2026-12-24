@extends('layouts.app')

@section('title', 'الإيرادات المتنوعة')
@section('subtitle', 'إيرادات نقدية بخلاف مبيعات الكاشير')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-2">
        <x-stat label="إيرادات الشهر" :value="number_format($total, 2)" prefix="ر.س" icon="wallet" tone="teal" />
        <div class="flex gap-2">
            <a href="{{ route('company.expenses.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">المصروفات</a>
            @can('incomes.create')
                <a href="{{ route('company.incomes.create', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> إيراد جديد</a>
            @endcan
        </div>
    </div>

    <div class="card mt-4 overflow-hidden">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50">
                <tr>
                    <th class="table-th">السند</th>
                    <th class="table-th">التاريخ</th>
                    <th class="table-th">التصنيف</th>
                    <th class="table-th">البيان</th>
                    <th class="table-th">المبلغ</th>
                    <th class="table-th"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse ($incomes as $income)
                    <tr>
                        <td class="table-td font-mono text-xs">{{ $income->voucher_no }}</td>
                        <td class="table-td text-xs text-slate-500">{{ $income->income_date->format('Y-m-d') }}</td>
                        <td class="table-td text-xs">{{ $income->category ?? '—' }}</td>
                        <td class="table-td">{{ $income->description }}</td>
                        <td class="table-td font-semibold text-emerald-600">{{ number_format((float) $income->amount, 2) }}</td>
                        <td class="table-td">
                            @can('incomes.delete')
                                <form method="POST" action="{{ route('company.incomes.destroy', ['company' => $currentCompany->slug, 'income' => $income]) }}" onsubmit="return confirm('حذف الإيراد؟')">
                                    @csrf @method('DELETE')
                                    <button class="text-slate-300 hover:text-rose-500"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10"><x-empty title="لا توجد إيرادات" icon="wallet" /></td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-100 px-4 py-3">{{ $incomes->links() }}</div>
    </div>
@endsection