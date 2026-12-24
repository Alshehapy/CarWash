@extends('layouts.app')

@section('title', $customer->name)
@section('subtitle', 'ملف العميل · '.$customer->phone)

@section('content')
    <a href="{{ route('company.customers.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">
        <i data-lucide="arrow-right" class="h-4 w-4"></i> العملاء
    </a>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        @can('customers.update')
            <form method="POST" action="{{ route('company.customers.wallet', ['company' => $currentCompany->slug, 'customer' => $customer]) }}" class="card space-y-2 p-4">
                @csrf
                <h3 class="flex items-center gap-2 text-sm font-bold text-slate-700"><i data-lucide="wallet" class="h-4 w-4 text-emerald-500"></i> رصيد المحفظة</h3>
                <select name="type" class="input">
                    <option value="credit">إيداع</option>
                    <option value="debit">خصم</option>
                </select>
                <input type="number" step="0.01" min="0.01" name="amount" class="input" placeholder="المبلغ" required>
                <input type="text" name="notes" class="input" placeholder="ملاحظة (اختياري)">
                <button class="btn btn-primary btn-sm w-full">تحديث المحفظة</button>
            </form>

            <form method="POST" action="{{ route('company.customers.loyalty', ['company' => $currentCompany->slug, 'customer' => $customer]) }}" class="card space-y-2 p-4">
                @csrf
                <h3 class="flex items-center gap-2 text-sm font-bold text-slate-700"><i data-lucide="star" class="h-4 w-4 text-amber-500"></i> نقاط الولاء</h3>
                <select name="type" class="input">
                    <option value="earn">إضافة نقاط</option>
                    <option value="redeem">استبدال نقاط</option>
                </select>
                <input type="number" min="1" name="points" class="input" placeholder="عدد النقاط" required>
                <button class="btn btn-primary btn-sm w-full">تحديث النقاط</button>
            </form>
        @endcan

        @can('vehicles.create')
            <form method="POST" action="{{ route('company.customers.vehicles.store', ['company' => $currentCompany->slug, 'customer' => $customer]) }}" class="card space-y-2 p-4">
                @csrf
                <h3 class="flex items-center gap-2 text-sm font-bold text-slate-700"><i data-lucide="car" class="h-4 w-4 text-brand-500"></i> إضافة سيارة</h3>
                <input type="text" name="plate_number" class="input" placeholder="رقم اللوحة" required>
                <select name="vehicle_class_id" class="input">
                    <option value="">الفئة</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}">{{ $class->name_ar }}</option>
                    @endforeach
                </select>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="make" class="input" placeholder="الصانع">
                    <input type="text" name="model" class="input" placeholder="الموديل">
                </div>
                <button class="btn btn-primary btn-sm w-full">إضافة السيارة</button>
            </form>
        @endcan
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="card p-5">
            <div class="flex items-center gap-3">
                <span class="grid h-14 w-14 place-items-center rounded-2xl bg-brand-50 text-xl font-bold text-brand-700">{{ mb_substr($customer->name, 0, 1) }}</span>
                <div>
                    <p class="text-lg font-bold text-slate-800">{{ $customer->name }}</p>
                    <p class="font-mono text-xs text-slate-500" dir="ltr">{{ $customer->phone }}</p>
                </div>
            </div>
            <dl class="mt-5 space-y-3 text-sm">
                <div class="flex items-center justify-between"><dt class="text-slate-400">رصيد المحفظة</dt><dd class="font-bold text-emerald-600">{{ number_format((float) $customer->wallet_balance, 2) }} ر.س</dd></div>
                <div class="flex items-center justify-between"><dt class="text-slate-400">نقاط الولاء</dt><dd class="font-bold text-amber-600">{{ $customer->loyalty_points }} نقطة</dd></div>
                <div class="flex items-center justify-between"><dt class="text-slate-400">عدد السيارات</dt><dd class="font-semibold">{{ $customer->vehicles->count() }}</dd></div>
                <div class="flex items-center justify-between"><dt class="text-slate-400">مصدر التسجيل</dt><dd class="font-semibold">{{ ['pos' => 'الكاشير', 'booking' => 'الحجز', 'app' => 'التطبيق'][$customer->source] ?? $customer->source }}</dd></div>
            </dl>
        </div>

        <div class="card p-5 lg:col-span-2">
            <h3 class="font-bold text-slate-800">سيارات العميل</h3>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @forelse ($customer->vehicles as $vehicle)
                    <div class="rounded-xl border border-slate-200 p-3">
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-2 font-semibold text-slate-700"><i data-lucide="car" class="h-4 w-4 text-brand-500"></i> {{ $vehicle->plate_number }}</span>
                            <span class="badge bg-slate-100 text-slate-600">{{ $vehicle->vehicleClass?->name_ar ?? '—' }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-400">{{ $vehicle->make }} {{ $vehicle->model }} · {{ $vehicle->color }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">لا توجد سيارات مسجلة.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div class="card p-5">
            <h3 class="font-bold text-slate-800">الاشتراكات</h3>
            <div class="mt-3 space-y-3">
                @forelse ($customer->subscriptions as $subscription)
                    <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2 text-sm">
                        <div>
                            <p class="font-semibold text-slate-700">{{ $subscription->plan?->name }}</p>
                            <p class="text-[11px] text-slate-400">متبقٍ {{ $subscription->remainingVisits() }} من {{ $subscription->visits_total }} زيارة · تنتهي {{ $subscription->expires_at->format('Y-m-d') }}</p>
                        </div>
                        <x-status-badge :status="$subscription->status" />
                    </div>
                @empty
                    <p class="text-sm text-slate-400">لا توجد اشتراكات.</p>
                @endforelse
            </div>
        </div>

        <div class="card p-5">
            <h3 class="font-bold text-slate-800">حركات المحفظة</h3>
            <div class="mt-3 space-y-2">
                @forelse ($customer->walletTransactions->take(6) as $transaction)
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-500">{{ $transaction->type === 'credit' ? 'إيداع' : 'خصم' }} · {{ $transaction->created_at->format('Y-m-d') }}</span>
                        <span class="font-semibold {{ $transaction->type === 'credit' ? 'text-emerald-600' : 'text-rose-600' }}">{{ number_format((float) $transaction->amount, 2) }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">لا توجد حركات.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-bold text-slate-800">آخر الفواتير</h3></div>
        <table class="min-w-full divide-y divide-slate-100">
            <tbody class="divide-y divide-slate-50">
                @forelse ($invoices as $invoice)
                    <tr>
                        <td class="table-td font-mono text-xs">
                            <a href="{{ route('company.invoices.show', ['company' => $currentCompany->slug, 'invoice' => $invoice]) }}" class="text-brand-600 hover:underline">{{ $invoice->number }}</a>
                        </td>
                        <td class="table-td text-xs text-slate-500">{{ optional($invoice->issued_at)->format('Y-m-d H:i') }}</td>
                        <td class="table-td font-semibold">{{ number_format((float) $invoice->total, 2) }}</td>
                        <td class="table-td"><x-status-badge :status="$invoice->status" /></td>
                    </tr>
                @empty
                    <tr><td class="px-4 py-8"><x-empty title="لا توجد فواتير" icon="receipt-text" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection