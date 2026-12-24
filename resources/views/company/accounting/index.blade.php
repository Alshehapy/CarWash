@extends('layouts.app')

@section('title', 'الفترات المحاسبية')
@section('subtitle', 'إقفال الشهور والسنوات وحفظ اللقطات الأرشيفية')

@section('content')
    <div class="card flex flex-wrap items-center justify-between gap-3 p-4">
        <form method="GET" class="flex items-end gap-2">
            <div>
                <label class="label">السنة</label>
                <input type="number" name="year" value="{{ $year }}" class="input w-28">
            </div>
            <button class="btn btn-ghost">عرض</button>
        </form>

        @if (! $yearClosed)
            <form method="POST" action="{{ route('company.accounting.close', ['company' => $currentCompany->slug]) }}" onsubmit="return confirm('إقفال السنة المالية كاملة؟')">
                @csrf
                <input type="hidden" name="year" value="{{ $year }}">
                <input type="hidden" name="month" value="">
                <button class="btn btn-danger btn-sm">إقفال السنة {{ $year }}</button>
            </form>
        @else
            <span class="badge bg-rose-50 text-rose-600">السنة {{ $year }} مقفلة</span>
        @endif
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">الشهر</th>
                        <th class="table-th">الإيرادات</th>
                        <th class="table-th">المصروفات</th>
                        <th class="table-th">الحالة</th>
                        <th class="table-th">إجراء</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach ($months as $row)
                        <tr>
                            <td class="table-td font-semibold">{{ $row['label'] }}</td>
                            <td class="table-td">{{ number_format($row['revenue'], 2) }}</td>
                            <td class="table-td">{{ number_format($row['expenses'], 2) }}</td>
                            <td class="table-td"><x-status-badge :status="$row['status']" /></td>
                            <td class="table-td">
                                @if ($row['status'] === 'closed' && $row['period'])
                                    @can('accounting.reopen')
                                        <form method="POST" action="{{ route('company.accounting.reopen', ['company' => $currentCompany->slug, 'period' => $row['period']]) }}" class="flex items-center gap-1">
                                            @csrf
                                            <input type="text" name="reason" placeholder="سبب إعادة الفتح" class="input w-40 py-1 text-xs" required>
                                            <button class="btn btn-ghost btn-sm">إعادة فتح</button>
                                        </form>
                                    @endcan
                                @else
                                    @can('accounting.close')
                                        <form method="POST" action="{{ route('company.accounting.close', ['company' => $currentCompany->slug]) }}" onsubmit="return confirm('إقفال هذا الشهر؟')">
                                            @csrf
                                            <input type="hidden" name="year" value="{{ $year }}">
                                            <input type="hidden" name="month" value="{{ $row['month'] }}">
                                            <button class="btn btn-ghost btn-sm">إقفال</button>
                                        </form>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection