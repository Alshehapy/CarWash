@extends('layouts.app')

@section('title', 'تقارير الورديات')
@section('subtitle', 'ضبط النقدية وفروقات الإغلاق الأعمى')

@section('content')
    <div class="grid gap-4 sm:grid-cols-4">
        <x-stat label="ورديات مفتوحة" :value="$stats['open']" icon="lock-open" tone="teal" />
        <x-stat label="ورديات مغلقة" :value="$stats['closed']" icon="lock" tone="slate" />
        <x-stat label="إجمالي العجز" :value="number_format(abs($stats['shortage']), 2)" prefix="ر.س" icon="trending-down" tone="rose" />
        <x-stat label="إجمالي الفائض" :value="number_format($stats['surplus'], 2)" prefix="ر.س" icon="trending-up" tone="amber" />
    </div>

    <div class="card mt-4 p-4">
        <form method="GET" class="grid gap-3 md:grid-cols-12">
            <div class="md:col-span-3">
                <label class="label">الفرع</label>
                <select name="branch_id" class="input">
                    <option value="">الكل</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="label">الحالة</label>
                <select name="status" class="input">
                    <option value="">الكل</option>
                    <option value="open" @selected(request('status') === 'open')>مفتوحة</option>
                    <option value="closed" @selected(request('status') === 'closed')>مغلقة</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="label">من</label>
                <input type="date" name="from" value="{{ request('from') }}" class="input">
            </div>
            <div class="md:col-span-2">
                <label class="label">إلى</label>
                <input type="date" name="to" value="{{ request('to') }}" class="input">
            </div>
            <div class="flex items-end md:col-span-3">
                <button class="btn btn-primary">تصفية</button>
            </div>
        </form>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">الكاشير</th>
                        <th class="table-th">الفرع</th>
                        <th class="table-th">البداية</th>
                        <th class="table-th">النهاية</th>
                        <th class="table-th">افتتاحي</th>
                        <th class="table-th">المتوقع</th>
                        <th class="table-th">المعلن</th>
                        <th class="table-th">الفارق</th>
                        <th class="table-th">الحالة</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($shifts as $shift)
                        <tr>
                            <td class="table-td font-semibold">{{ $shift->user?->name }}</td>
                            <td class="table-td">{{ $shift->branch?->name }}</td>
                            <td class="table-td text-xs text-slate-500">{{ $shift->starts_at?->format('Y-m-d H:i') }}</td>
                            <td class="table-td text-xs text-slate-500">{{ $shift->ends_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="table-td">{{ number_format((float) $shift->opening_cash, 2) }}</td>
                            <td class="table-td">{{ $shift->expected_cash !== null ? number_format((float) $shift->expected_cash, 2) : '—' }}</td>
                            <td class="table-td">{{ $shift->closing_cash_declared !== null ? number_format((float) $shift->closing_cash_declared, 2) : '—' }}</td>
                            <td class="table-td font-semibold {{ $shift->difference === null ? 'text-slate-400' : ((float) $shift->difference < 0 ? 'text-rose-600' : 'text-emerald-600') }}">
                                {{ $shift->difference !== null ? number_format((float) $shift->difference, 2) : '—' }}
                            </td>
                            <td class="table-td"><x-status-badge :status="$shift->status" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-10"><x-empty title="لا توجد ورديات" icon="clock" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $shifts->links() }}</div>
    </div>
@endsection