@extends('layouts.app')

@section('title', 'الاشتراكات')
@section('subtitle', 'خطط الاشتراك بالزيارات ورصيد العملاء')

@section('content')
    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat label="اشتراكات فعالة" :value="$stats['active']" icon="ticket" tone="teal" />
        <x-stat label="زيارات متبقية" :value="$stats['visits_left']" icon="calendar-check" tone="amber" />
        <x-stat label="إيراد الاشتراكات" :value="number_format($stats['revenue'], 2)" prefix="ر.س" icon="wallet" tone="indigo" />
    </div>

    <div class="mt-4 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($plans as $plan)
            <div class="card p-5">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-slate-800">{{ $plan->name }}</h3>
                    <span class="badge bg-brand-50 text-brand-700">{{ $plan->subscriptions_count }} مشترك</span>
                </div>
                <p class="mt-2 text-2xl font-bold text-brand-700">{{ number_format((float) $plan->price, 2) }} <span class="text-sm text-slate-400">ر.س</span></p>
                <p class="mt-1 text-xs text-slate-400">{{ $plan->visits_count }} زيارة · صلاحية {{ $plan->validity_days }} يوم</p>
                <div class="mt-3 flex flex-wrap gap-1">
                    @foreach ($plan->services as $service)
                        <span class="badge bg-slate-100 text-slate-600">{{ $service->name_ar }}</span>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">اشتراكات العملاء</h2>
            <form method="GET">
                <select name="status" class="input py-1.5 text-xs" onchange="this.form.submit()">
                    <option value="">كل الحالات</option>
                    @foreach (['active' => 'فعال', 'exhausted' => 'مستنفد', 'expired' => 'منتهي', 'cancelled' => 'ملغى'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">العميل</th>
                        <th class="table-th">الباقة</th>
                        <th class="table-th">الزيارات</th>
                        <th class="table-th">المتبقي</th>
                        <th class="table-th">تنتهي</th>
                        <th class="table-th">الحالة</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($subscriptions as $subscription)
                        <tr>
                            <td class="table-td font-semibold">{{ $subscription->customer?->name }}</td>
                            <td class="table-td">{{ $subscription->plan?->name }}</td>
                            <td class="table-td">{{ $subscription->visits_used }} / {{ $subscription->visits_total }}</td>
                            <td class="table-td font-semibold text-brand-700">{{ $subscription->remainingVisits() }}</td>
                            <td class="table-td text-xs text-slate-500">{{ $subscription->expires_at->format('Y-m-d') }}</td>
                            <td class="table-td"><x-status-badge :status="$subscription->status" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8"><x-empty title="لا توجد اشتراكات" icon="ticket" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $subscriptions->links() }}</div>
    </div>
@endsection