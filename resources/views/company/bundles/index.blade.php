@extends('layouts.app')

@section('title', 'باقات الخدمات')
@section('subtitle', 'تجميع خدمات بسعر إجمالي مخفض')

@section('content')
    <div class="flex justify-end">
        @can('bundles.create')
            <a href="{{ route('company.bundles.create', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> باقة جديدة</a>
        @endcan
    </div>

    <div class="mt-4 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @forelse ($bundles as $bundle)
            <div class="card p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="font-bold text-slate-800">{{ $bundle->name_ar }}</h3>
                        <p class="text-[11px] text-slate-400">{{ $bundle->is_active ? 'نشطة' : 'متوقفة' }}</p>
                    </div>
                    <span class="text-lg font-bold text-amber-600">{{ number_format((float) $bundle->price, 2) }} <span class="text-xs">ر.س</span></span>
                </div>
                <div class="mt-3 flex flex-wrap gap-1">
                    @foreach ($bundle->services as $service)
                        <span class="badge bg-slate-100 text-slate-600">{{ $service->name_ar }}</span>
                    @endforeach
                </div>
                <div class="mt-4 flex gap-2">
                    @can('bundles.update')
                        <a href="{{ route('company.bundles.edit', ['company' => $currentCompany->slug, 'bundle' => $bundle]) }}" class="btn btn-ghost btn-sm flex-1">تعديل</a>
                    @endcan
                    @can('bundles.delete')
                        <form method="POST" action="{{ route('company.bundles.destroy', ['company' => $currentCompany->slug, 'bundle' => $bundle]) }}" onsubmit="return confirm('حذف الباقة؟')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm">حذف</button>
                        </form>
                    @endcan
                </div>
            </div>
        @empty
            <div class="md:col-span-2 lg:col-span-3"><x-empty title="لا توجد باقات" icon="gift" /></div>
        @endforelse
    </div>
@endsection