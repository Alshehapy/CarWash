@extends('layouts.app')

@section('title', 'إدارة الخدمات')
@section('subtitle', 'الخدمات والأسعار ومصفوفة التوفر')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex gap-2">
            <a href="{{ route('company.catalog.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">مصفوفة الأسعار</a>
            <a href="{{ route('company.bundles.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">الباقات</a>
            <a href="{{ route('company.plans.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">خطط الاشتراك</a>
        </div>
        @can('services.create')
            <a href="{{ route('company.services.create', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm">
                <i data-lucide="plus" class="h-4 w-4"></i> خدمة جديدة
            </a>
        @endcan
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">الخدمة</th>
                        <th class="table-th">التصنيف</th>
                        <th class="table-th">النوع</th>
                        <th class="table-th">المدة</th>
                        <th class="table-th">الأسعار</th>
                        <th class="table-th">الحالة</th>
                        <th class="table-th"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 bg-white">
                    @forelse ($services as $service)
                        <tr class="hover:bg-slate-50/60">
                            <td class="table-td font-semibold text-slate-700">{{ $service->name_ar }}</td>
                            <td class="table-td text-xs text-slate-500">{{ $service->category?->name_ar ?? '—' }}</td>
                            <td class="table-td text-xs">{{ $service->type === 'addon' ? 'إضافة' : 'خدمة' }}</td>
                            <td class="table-td text-xs text-slate-500">{{ $service->duration_minutes }} د</td>
                            <td class="table-td text-xs text-slate-500">{{ $service->prices->count() }} فئة</td>
                            <td class="table-td">
                                @if ($service->is_active)
                                    <span class="badge bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">نشطة</span>
                                @else
                                    <span class="badge bg-slate-100 text-slate-500">متوقفة</span>
                                @endif
                            </td>
                            <td class="table-td">
                                <div class="flex items-center gap-1">
                                    @can('services.update')
                                        <a href="{{ route('company.services.edit', ['company' => $currentCompany->slug, 'service' => $service]) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-brand-600"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                                    @endcan
                                    @can('services.delete')
                                        <form method="POST" action="{{ route('company.services.destroy', ['company' => $currentCompany->slug, 'service' => $service]) }}" onsubmit="return confirm('حذف الخدمة؟')">
                                            @csrf @method('DELETE')
                                            <button class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10"><x-empty title="لا توجد خدمات" description="أضف أول خدمة لتبدأ البيع من الكاشير." icon="sparkles" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection