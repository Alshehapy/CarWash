@extends('layouts.print')

@section('title', 'فاتورة '.$invoice->number)

@section('content')
    @php $company = $invoice->branch->company; @endphp
    <div class="mx-auto w-[80mm] bg-white px-3 py-4 font-sans text-[11px] leading-tight text-slate-800 shadow-sm">
        <div class="text-center">
            <p class="text-base font-bold">{{ $company->name_ar }}</p>
            @if ($company->name_en)<p class="text-[10px] text-slate-500">{{ $company->name_en }}</p>@endif
            <p class="mt-1 text-[10px] text-slate-500">{{ $invoice->branch->name }} · {{ $company->city }}</p>
            <p class="text-[10px] text-slate-500">الرقم الضريبي: {{ $company->vat_number }}</p>
            <p class="text-[10px] text-slate-500">{{ $company->phone }}</p>
        </div>

        <div class="my-2 border-y border-dashed border-slate-300 py-1.5">
            <p class="text-center text-xs font-bold">فاتورة ضريبية مبسطة</p>
            <div class="mt-1 flex justify-between text-[10px] text-slate-600">
                <span>رقم: {{ $invoice->number }}</span>
                <span>{{ optional($invoice->issued_at)->format('Y-m-d H:i') }}</span>
            </div>
            <div class="flex justify-between text-[10px] text-slate-600">
                <span>الكاشير: {{ $invoice->cashier?->name }}</span>
                <span>{{ $invoice->customer?->name ?? 'عميل عابر' }}</span>
            </div>
            @if ($invoice->vehicle)
                <div class="flex justify-between text-[10px] text-slate-600">
                    <span>السيارة: {{ $invoice->vehicle->plate_number }}</span>
                    <span>{{ $invoice->vehicle->make }} {{ $invoice->vehicle->model }}</span>
                </div>
            @endif
        </div>

        <table class="w-full">
            <thead>
                <tr class="border-b border-slate-300 text-[10px] text-slate-500">
                    <th class="py-1 text-right">البند</th>
                    <th class="py-1 text-center">الكمية</th>
                    <th class="py-1 text-left">المبلغ</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->items as $item)
                    <tr class="border-b border-slate-100">
                        <td class="py-1 text-right">{{ $item->name_snapshot }}</td>
                        <td class="py-1 text-center">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</td>
                        <td class="py-1 text-left">{{ number_format((float) $item->subtotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="mt-2 space-y-0.5 border-t border-dashed border-slate-300 pt-2 text-[11px]">
            <div class="flex justify-between"><span class="text-slate-500">المجموع</span><span>{{ number_format((float) $invoice->subtotal, 2) }}</span></div>
            @if ((float) $invoice->discount_amount > 0)
                <div class="flex justify-between text-rose-600"><span>الخصم</span><span>− {{ number_format((float) $invoice->discount_amount, 2) }}</span></div>
            @endif
            <div class="flex justify-between"><span class="text-slate-500">ضريبة ({{ rtrim(rtrim(number_format((float) $invoice->vat_rate, 2), '0'), '.') }}%)</span><span>{{ number_format((float) $invoice->vat_amount, 2) }}</span></div>
            <div class="flex justify-between border-t border-slate-300 pt-1 text-sm font-bold"><span>الإجمالي</span><span>{{ number_format((float) $invoice->total, 2) }} ر.س</span></div>
            <div class="flex justify-between text-slate-500"><span>المدفوع</span><span>{{ number_format((float) $invoice->paid_amount, 2) }}</span></div>
            @if ((float) $invoice->change_amount > 0)
                <div class="flex justify-between text-slate-500"><span>الفكة</span><span>{{ number_format((float) $invoice->change_amount, 2) }}</span></div>
            @endif
        </div>

        <div class="mt-3 flex flex-col items-center gap-1">
            @if ($qrSvg)
                <div class="h-28 w-28">{!! $qrSvg !!}</div>
            @endif
            <p class="text-center text-[9px] text-slate-400">رمز الاستجابة السريع المتوافق مع هيئة الزكاة والضريبة والجمارك</p>
        </div>

        <p class="mt-2 text-center text-[10px] text-slate-500">شكراً لتعاملكم معنا · {{ $company->name_ar }}</p>

        @if ($invoice->status === 'cancelled')
            <p class="mt-1 text-center text-xs font-bold text-rose-600">— فاتورة ملغاة —</p>
        @endif
    </div>
@endsection