@extends('layouts.app')

@section('title', 'فاتورة '.$invoice->number)
@section('subtitle', optional($invoice->issued_at)->translatedFormat('l، d F Y · H:i'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('company.invoices.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">
            <i data-lucide="arrow-right" class="h-4 w-4"></i> الفواتير
        </a>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('company.invoices.print', ['company' => $currentCompany->slug, 'invoice' => $invoice]) }}" target="_blank" class="btn btn-ghost btn-sm">
                <i data-lucide="printer" class="h-4 w-4"></i> طباعة
            </a>
            @if (! $invoice->isCancelled() && $invoice->type === 'sale')
                <div x-data="{ open: false }" class="relative">
                    <button type="button" @click="open = !open" class="btn btn-danger btn-sm">
                        <i data-lucide="ban" class="h-4 w-4"></i> إلغاء الفاتورة
                    </button>
                    <div x-show="open" x-cloak @click.outside="open = false" class="absolute end-0 z-20 mt-2 w-72 rounded-xl border border-slate-200 bg-white p-3 shadow-xl">
                        <form method="POST" action="{{ route('company.invoices.cancel', ['company' => $currentCompany->slug, 'invoice' => $invoice]) }}" class="space-y-2">
                            @csrf
                            <label class="label text-xs">سبب الإلغاء (إلزامي)</label>
                            <input type="text" name="reason" required class="input" placeholder="مثال: خطأ في الخدمة">
                            <button type="submit" class="btn btn-danger w-full btn-sm">تأكيد الإلغاء وإصدار إشعار دائن</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if ($invoice->isCancelled())
        <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <p class="font-semibold">هذه الفاتورة ملغاة.</p>
            @if ($invoice->cancel_reason)<p class="mt-1 text-xs">السبب: {{ $invoice->cancel_reason }}</p>@endif
        </div>
    @endif

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="card p-5 lg:col-span-2">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs text-slate-400">رقم الفاتورة</p>
                    <p class="font-mono text-lg font-bold text-slate-800">{{ $invoice->number }}</p>
                </div>
                <x-status-badge :status="$invoice->status" />
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="table-th">البند</th>
                            <th class="table-th">الكمية</th>
                            <th class="table-th">السعر</th>
                            <th class="table-th">الإجمالي</th>
                            <th class="table-th">العامل</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @foreach ($invoice->items as $item)
                            <tr>
                                <td class="table-td">
                                    {{ $item->name_snapshot }}
                                    @if ($item->is_covered_by_subscription)
                                        <span class="badge ms-1 bg-emerald-50 text-emerald-600">اشتراك</span>
                                    @endif
                                </td>
                                <td class="table-td">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</td>
                                <td class="table-td">{{ number_format((float) $item->unit_price, 2) }}</td>
                                <td class="table-td font-semibold">{{ number_format((float) $item->subtotal, 2) }}</td>
                                <td class="table-td text-xs text-slate-500">{{ $item->employee?->name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex flex-col items-end gap-1 border-t border-slate-100 pt-3 text-sm">
                <div class="flex w-full max-w-xs justify-between"><span class="text-slate-500">المجموع</span><span>{{ number_format((float) $invoice->subtotal, 2) }}</span></div>
                @if ((float) $invoice->discount_amount > 0)
                    <div class="flex w-full max-w-xs justify-between text-rose-500"><span>الخصم</span><span>− {{ number_format((float) $invoice->discount_amount, 2) }}</span></div>
                @endif
                <div class="flex w-full max-w-xs justify-between"><span class="text-slate-500">ضريبة {{ rtrim(rtrim(number_format((float) $invoice->vat_rate, 2), '0'), '.') }}%</span><span>{{ number_format((float) $invoice->vat_amount, 2) }}</span></div>
                <div class="flex w-full max-w-xs justify-between border-t border-slate-200 pt-1 text-base font-bold"><span>الإجمالي</span><span>{{ number_format((float) $invoice->total, 2) }} ر.س</span></div>
            </div>
        </div>

        <div class="space-y-4">
            <div class="card p-5">
                <h3 class="font-bold text-slate-800">معلومات الفاتورة</h3>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-400">الفرع</dt><dd class="font-medium">{{ $invoice->branch?->name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-400">الكاشير</dt><dd class="font-medium">{{ $invoice->cashier?->name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-400">العميل</dt><dd class="font-medium">{{ $invoice->customer?->name ?? 'عميل عابر' }}</dd></div>
                    @if ($invoice->vehicle)
                        <div class="flex justify-between"><dt class="text-slate-400">السيارة</dt><dd class="font-medium">{{ $invoice->vehicle->plate_number }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-slate-400">المدفوع</dt><dd class="font-medium">{{ number_format((float) $invoice->paid_amount, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-400">الفكة</dt><dd class="font-medium">{{ number_format((float) $invoice->change_amount, 2) }}</dd></div>
                </dl>
            </div>

            <div class="card p-5">
                <h3 class="font-bold text-slate-800">المدفوعات</h3>
                <div class="mt-3 space-y-2">
                    @forelse ($invoice->payments as $payment)
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-500">
                                {{ ['cash' => 'نقدي', 'pos_card' => 'شبكة/فيزا', 'wallet' => 'محفظة', 'bank_transfer' => 'تحويل'][$payment->method] ?? $payment->method }}
                            </span>
                            <span class="font-semibold">{{ number_format((float) $payment->amount, 2) }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">لا توجد مدفوعات.</p>
                    @endforelse
                </div>
            </div>

            @if ($qrSvg)
                <div class="card flex flex-col items-center p-5">
                    <h3 class="mb-2 font-bold text-slate-800">رمز ZATCA</h3>
                    <div class="h-40 w-40">{!! $qrSvg !!}</div>
                </div>
            @endif
        </div>
    </div>

    @if ($invoice->creditNotes->isNotEmpty())
        <div class="card mt-4 overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-bold text-slate-800">الإشعارات الدائنة المرتبطة</h3></div>
            <table class="min-w-full divide-y divide-slate-100">
                <tbody class="divide-y divide-slate-50">
                    @foreach ($invoice->creditNotes as $credit)
                        <tr>
                            <td class="table-td font-mono text-xs">{{ $credit->number }}</td>
                            <td class="table-td">{{ optional($credit->issued_at)->format('Y-m-d H:i') }}</td>
                            <td class="table-td font-semibold">{{ number_format((float) $credit->total, 2) }}</td>
                            <td class="table-td"><x-status-badge :status="$credit->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection