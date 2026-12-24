@extends('layouts.platform')

@section('title', 'نظرة عامة على المنصة')
@section('subtitle', 'مؤشرات الشركات والاشتراكات والإيرادات')

@section('content')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'إجمالي الشركات', 'value' => number_format($stats['companies']), 'icon' => 'building-2', 'tone' => 'text-violet-300'],
            ['label' => 'شركات فعالة', 'value' => number_format($stats['active']), 'icon' => 'check-circle-2', 'tone' => 'text-emerald-300'],
            ['label' => 'إجمالي المستخدمين', 'value' => number_format($stats['users']), 'icon' => 'users', 'tone' => 'text-sky-300'],
            ['label' => 'إجمالي الفواتير', 'value' => number_format($stats['invoices']), 'icon' => 'receipt-text', 'tone' => 'text-amber-300'],
        ] as $card)
            <div class="rounded-2xl border border-white/10 bg-slate-900 p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm text-slate-400">{{ $card['label'] }}</p>
                        <p class="mt-2 text-2xl font-bold">{{ $card['value'] }}</p>
                    </div>
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-white/5 {{ $card['tone'] }}">
                        <i data-lucide="{{ $card['icon'] }}" class="h-5 w-5"></i>
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="rounded-2xl border border-white/10 bg-slate-900 p-5 lg:col-span-2">
            <h2 class="font-bold">إيرادات الشركات</h2>
            <p class="text-xs text-slate-400">إجمالي المبيعات المحصلة لكل شركة</p>
            <div class="mt-4 space-y-4">
                @php $maxRevenue = max(1, (float) $revenueByCompany->max('revenue')); @endphp
                @forelse ($revenueByCompany as $company)
                    <div>
                        <div class="mb-1 flex items-center justify-between text-sm">
                            <span class="font-medium text-slate-200">{{ $company->name_ar }}</span>
                            <span class="text-slate-400">{{ number_format((float) $company->revenue, 2) }} ر.س</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-white/5">
                            <div class="h-full rounded-full bg-gradient-to-l from-violet-500 to-fuchsia-500" style="width: {{ round(((float) $company->revenue / $maxRevenue) * 100) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">لا توجد بيانات.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border border-white/10 bg-slate-900 p-5">
            <h2 class="font-bold">ملخص الحالة</h2>
            <div class="mt-4 space-y-3 text-sm">
                <div class="flex items-center justify-between"><span class="text-slate-400">فترات تجريبية</span><span class="font-semibold">{{ $stats['trial'] }}</span></div>
                <div class="flex items-center justify-between"><span class="text-slate-400">حسابات موقوفة</span><span class="font-semibold text-rose-300">{{ $stats['suspended'] }}</span></div>
                <div class="flex items-center justify-between"><span class="text-slate-400">إجمالي الإيرادات</span><span class="font-semibold text-emerald-300">{{ number_format($stats['revenue'], 2) }}</span></div>
                <div class="flex items-center justify-between"><span class="text-slate-400">الحجوزات</span><span class="font-semibold">{{ $stats['bookings'] }}</span></div>
                <div class="flex items-center justify-between"><span class="text-slate-400">تذاكر دعم مفتوحة</span><span class="font-semibold">{{ $stats['open_tickets'] }}</span></div>
            </div>
            <a href="{{ route('platform.companies.create') }}" class="btn mt-5 w-full bg-violet-600 text-white hover:bg-violet-500">
                <i data-lucide="plus" class="h-4 w-4"></i> إنشاء شركة جديدة
            </a>
        </div>
    </div>

    <div class="mt-4 rounded-2xl border border-white/10 bg-slate-900">
        <div class="flex items-center justify-between border-b border-white/10 px-5 py-4">
            <h2 class="font-bold">أحدث الشركات</h2>
            <a href="{{ route('platform.companies.index') }}" class="text-xs font-semibold text-violet-300 hover:underline">عرض الكل</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-white/5">
                <thead>
                    <tr class="text-right text-xs uppercase text-slate-400">
                        <th class="px-4 py-3">الشركة</th>
                        <th class="px-4 py-3">المدينة</th>
                        <th class="px-4 py-3">الحالة</th>
                        <th class="px-4 py-3">تاريخ الإنشاء</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @foreach ($companies->take(6) as $company)
                        <tr class="text-sm hover:bg-white/5">
                            <td class="px-4 py-3">
                                <a href="{{ route('platform.companies.show', $company) }}" class="font-semibold text-white hover:text-violet-300">{{ $company->name_ar }}</a>
                                <span class="block text-[11px] text-slate-400">{{ $company->slug }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-300">{{ $company->city ?? '—' }}</td>
                            <td class="px-4 py-3"><x-status-badge :status="$company->status" /></td>
                            <td class="px-4 py-3 text-slate-400">{{ $company->created_at->format('Y-m-d') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection