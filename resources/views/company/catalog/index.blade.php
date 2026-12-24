@extends('layouts.app')

@section('title', 'الكتالوج والخدمات')
@section('subtitle', 'الأسعار المتمايزة حسب فئة السيارة والفرع')

@section('content')
    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('company.services.index', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm">إدارة الخدمات</a>
        <a href="{{ route('company.bundles.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">إدارة الباقات</a>
        <a href="{{ route('company.plans.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">خطط الاشتراك</a>
        <a href="{{ route('company.discounts.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">كوبونات الخصم</a>
    </div>

    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">مصفوفة أسعار الخدمات</h2>
            <span class="badge bg-brand-50 text-brand-700">حسب فئة السيارة</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">الخدمة</th>
                        <th class="table-th">التصنيف</th>
                        @foreach ($classes as $class)
                            <th class="table-th text-center">{{ $class->name_ar }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 bg-white">
                    @foreach ($services as $service)
                        <tr class="hover:bg-slate-50/60">
                            <td class="table-td font-semibold text-slate-700">
                                {{ $service->name_ar }}
                                <span class="block text-[11px] font-normal text-slate-400">{{ $service->duration_minutes }} دقيقة</span>
                            </td>
                            <td class="table-td text-xs text-slate-500">{{ $service->category?->name_ar }}</td>
                            @foreach ($classes as $class)
                                @php
                                    $price = $service->priceFor($class->id, $branchId);
                                    $available = $service->isAvailableFor($class->id);
                                @endphp
                                <td class="table-td text-center">
                                    @if (! $available)
                                        <span class="badge bg-rose-50 text-rose-500">غير متاحة</span>
                                    @elseif ($price > 0)
                                        <span class="font-semibold text-slate-700">{{ number_format($price, 2) }}</span>
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div class="card p-5">
            <h2 class="font-bold text-slate-800">باقات الخدمات</h2>
            <div class="mt-3 space-y-3">
                @forelse ($bundles as $bundle)
                    <div class="rounded-xl border border-amber-200 bg-amber-50/40 p-3">
                        <div class="flex items-center justify-between">
                            <p class="font-semibold text-slate-700">{{ $bundle->name_ar }}</p>
                            <span class="font-bold text-amber-700">{{ number_format((float) $bundle->price, 2) }} ر.س</span>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-1">
                            @foreach ($bundle->services as $service)
                                <span class="badge bg-white text-slate-500 ring-1 ring-slate-200">{{ $service->name_ar }}</span>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">لا توجد باقات.</p>
                @endforelse
            </div>
        </div>

        <div class="card p-5">
            <h2 class="font-bold text-slate-800">خطط الاشتراكات</h2>
            <div class="mt-3 space-y-3">
                @forelse ($plans as $plan)
                    <div class="rounded-xl border border-slate-200 p-3">
                        <div class="flex items-center justify-between">
                            <p class="font-semibold text-slate-700">{{ $plan->name }}</p>
                            <span class="font-bold text-brand-700">{{ number_format((float) $plan->price, 2) }} ر.س</span>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-400">{{ $plan->visits_count }} زيارة · صلاحية {{ $plan->validity_days }} يوم</p>
                        <div class="mt-2 flex flex-wrap gap-1">
                            @foreach ($plan->services as $service)
                                <span class="badge bg-brand-50 text-brand-600">{{ $service->name_ar }}</span>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">لا توجد خطط اشتراك.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection