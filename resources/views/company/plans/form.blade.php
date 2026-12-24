@extends('layouts.app')

@section('title', $plan->exists ? 'تعديل خطة' : 'خطة اشتراك جديدة')

@section('content')
    <form method="POST" action="{{ $plan->exists ? route('company.plans.update', ['company' => $currentCompany->slug, 'plan' => $plan]) : route('company.plans.store', ['company' => $currentCompany->slug]) }}" class="grid gap-4 lg:grid-cols-3">
        @csrf
        @if ($plan->exists) @method('PUT') @endif

        <div class="card space-y-4 p-5 lg:col-span-2">
            <div>
                <label class="label">اسم الخطة *</label>
                <input type="text" name="name" value="{{ old('name', $plan->name) }}" class="input" required>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="label">السعر *</label>
                    <input type="number" step="0.01" min="0" name="price" value="{{ old('price', $plan->price) }}" class="input" required>
                </div>
                <div>
                    <label class="label">عدد الزيارات *</label>
                    <input type="number" min="1" name="visits_count" value="{{ old('visits_count', $plan->visits_count) }}" class="input" required>
                </div>
                <div>
                    <label class="label">الصلاحية (يوم) *</label>
                    <input type="number" min="1" name="validity_days" value="{{ old('validity_days', $plan->validity_days) }}" class="input" required>
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $plan->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-brand-600"> متاحة للبيع</label>
            <div>
                <label class="label">الخدمات المشمولة *</label>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($services as $service)
                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <input type="checkbox" name="service_ids[]" value="{{ $service->id }}" @checked(in_array($service->id, old('service_ids', $plan->services->pluck('id')->all()))) class="h-4 w-4 rounded border-slate-300 text-brand-600">
                            {{ $service->name_ar }}
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <button type="submit" class="btn btn-primary w-full py-3">حفظ الخطة</button>
            <a href="{{ route('company.plans.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost w-full">رجوع</a>
        </div>
    </form>
@endsection