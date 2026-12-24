@extends('layouts.app')

@section('title', 'أمر نقل '.$transfer->transfer_number)

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('company.transfers.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">رجوع</a>
        <div class="flex gap-2">
            @if ($transfer->status === 'draft')
                @can('transfers.update')
                    <form method="POST" action="{{ route('company.transfers.send', ['company' => $currentCompany->slug, 'transfer' => $transfer]) }}" onsubmit="return confirm('إرسال الشحنة وخصم الرصيد؟')">
                        @csrf
                        <button class="btn btn-primary btn-sm">إرسال الشحنة</button>
                    </form>
                @endcan
            @elseif ($transfer->status === 'sent')
                @can('transfers.receive')
                    <form method="POST" action="{{ route('company.transfers.receive', ['company' => $currentCompany->slug, 'transfer' => $transfer]) }}" onsubmit="return confirm('تأكيد استلام الشحنة؟')">
                        @csrf
                        <button class="btn btn-primary btn-sm">استلام الشحنة</button>
                    </form>
                @endcan
            @else
                <x-status-badge :status="$transfer->status" />
            @endif
        </div>
    </div>

    <div class="card mt-4 p-5">
        <div class="grid gap-3 text-sm sm:grid-cols-3">
            <div><span class="text-slate-400">من: </span>{{ $transfer->fromBranch?->name }}</div>
            <div><span class="text-slate-400">إلى: </span>{{ $transfer->toBranch?->name }}</div>
            <div><span class="text-slate-400">الحالة: </span><x-status-badge :status="$transfer->status" /></div>
        </div>

        <table class="mt-4 min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50">
                <tr>
                    <th class="table-th">الصنف</th>
                    <th class="table-th">الكمية</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @foreach ($transfer->items as $line)
                    <tr>
                        <td class="table-td">{{ $line->item?->name_ar }}</td>
                        <td class="table-td font-semibold">{{ number_format((float) $line->quantity, 3) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection