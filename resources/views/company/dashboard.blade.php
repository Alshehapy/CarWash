@extends('layouts.app')

@section('title', 'لوحة التحكم')
@section('subtitle', $company->name_ar.' · '.now()->translatedFormat('l، d F Y'))

@section('content')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @if ($canViewFinancials)
            <x-stat label="إيرادات اليوم" :value="number_format($revenueToday, 2)" prefix="ر.س" icon="wallet" tone="teal" hint="الفواتير المحصلة اليوم" />
            <x-stat label="ربح اليوم التقديري" :value="number_format($profitToday, 2)" prefix="ر.س" icon="trending-up" tone="indigo" hint="بعد خصم التكلفة التقديرية" />
        @else
            <x-stat label="فواتير اليوم" :value="$carsToday" icon="receipt-text" tone="teal" hint="عدد السيارات المخدومة اليوم" />
            <x-stat label="الاشتراكات الفعالة" :value="$activeBookings" icon="calendar-clock" tone="indigo" hint="حجوزات اليوم النشطة" />
        @endif
        <x-stat label="سيارات اليوم" :value="$carsToday" icon="car" tone="amber" hint="عدد الفواتير الصادرة اليوم" />
        <x-stat label="إيراد الشهر" :value="number_format($revenueMonth, 2)" prefix="ر.س" icon="bar-chart-3" tone="sky" hint="من بداية الشهر حتى الآن" />
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="card p-5 lg:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-slate-800">مسار المبيعات آخر 7 أيام</h2>
                    <p class="text-xs text-slate-400">إجمالي الفواتير المحصلة يومياً</p>
                </div>
                @if ($canViewFinancials)
                    <span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-100">
                        {{ number_format($revenueMonth, 0) }} ر.س هذا الشهر
                    </span>
                @endif
            </div>
            <div class="h-64">
                <canvas id="salesChart"></canvas>
            </div>
        </div>

        <div class="card p-5">
            <h2 class="font-bold text-slate-800">أداء الفروع</h2>
            <p class="text-xs text-slate-400">مبيعات الشهر حسب الفرع</p>
            <div class="mt-4 space-y-4">
                @forelse ($branchPerformance as $branch)
                    @php
                        $max = max(1, (float) $branchPerformance->max('month_total'));
                        $pct = round(((float) $branch->month_total / $max) * 100);
                    @endphp
                    <div>
                        <div class="mb-1 flex items-center justify-between text-sm">
                            <span class="font-medium text-slate-700">{{ $branch->name }}</span>
                            @if ($canViewFinancials)
                                <span class="text-slate-500">{{ number_format((float) $branch->month_total, 0) }} ر.س</span>
                            @else
                                <span class="text-slate-400">{{ $branch->invoices_count ?? '' }}</span>
                            @endif
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-gradient-to-l from-brand-500 to-cyan-400" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">لا توجد بيانات بعد.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="card overflow-hidden lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-bold text-slate-800">أحدث الفواتير</h2>
                <a href="{{ route('company.invoices.index', ['company' => $company->slug]) }}" class="text-xs font-semibold text-brand-600 hover:underline">عرض الكل</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="table-th">الرقم</th>
                            <th class="table-th">العميل</th>
                            <th class="table-th">الفرع</th>
                            <th class="table-th">الإجمالي</th>
                            <th class="table-th">الحالة</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 bg-white">
                        @forelse ($recentInvoices as $invoice)
                            <tr class="hover:bg-slate-50/60">
                                <td class="table-td font-mono text-xs">
                                    <a href="{{ route('company.invoices.show', ['company' => $company->slug, 'invoice' => $invoice]) }}" class="text-brand-600 hover:underline">
                                        {{ $invoice->number }}
                                    </a>
                                </td>
                                <td class="table-td">{{ $invoice->customer?->name ?? 'عميل عابر' }}</td>
                                <td class="table-td">{{ $invoice->branch?->name }}</td>
                                <td class="table-td font-semibold">{{ number_format((float) $invoice->total, 2) }} <span class="text-xs text-slate-400">ر.س</span></td>
                                <td class="table-td"><x-status-badge :status="$invoice->status" /></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10"><x-empty title="لا توجد فواتير بعد" icon="receipt-text" /></td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-4">
            <div class="card p-5">
                <h2 class="font-bold text-slate-800">الخدمات الأكثر مبيعاً</h2>
                <div class="mt-3 space-y-3">
                    @forelse ($topServices as $line)
                        <div class="flex items-center justify-between text-sm">
                            <div class="flex items-center gap-2">
                                <span class="grid h-7 w-7 place-items-center rounded-lg bg-brand-50 text-brand-700">
                                    <i data-lucide="sparkles" class="h-3.5 w-3.5"></i>
                                </span>
                                <span class="text-slate-700">{{ $line->service?->name_ar ?? 'خدمة' }}</span>
                            </div>
                            <span class="text-xs text-slate-400">{{ $line->sold }} طلب</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">لا توجد مبيعات بعد.</p>
                    @endforelse
                </div>
            </div>

            <div class="card p-5">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-slate-800">تنبيهات المخزون</h2>
                    <span class="badge bg-amber-50 text-amber-700 ring-1 ring-amber-100">{{ $lowStock->count() }}</span>
                </div>
                <div class="mt-3 space-y-3">
                    @forelse ($lowStock as $item)
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-700">{{ $item->name_ar }}</span>
                            <span class="badge bg-rose-50 text-rose-600 ring-1 ring-rose-100">
                                {{ number_format((float) optional($item->stockBalances->first())->quantity, 2) }}
                            </span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">كل الأصناف ضمن الحدود الآمنة.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const canvas = document.getElementById('salesChart');
        if (!canvas || !window.Chart) return;

        new Chart(canvas, {
            type: 'line',
            data: {
                labels: @json($trendLabels),
                datasets: [{
                    label: 'الإيرادات',
                    data: @json($trendValues),
                    borderColor: '#0891b2',
                    backgroundColor: 'rgba(8, 145, 178, 0.12)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3,
                    pointBackgroundColor: '#0891b2',
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#94a3b8' } },
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { color: '#94a3b8' } },
                },
            },
        });
    });
</script>
@endpush