@extends('layouts.app')

@section('title', $bundle->exists ? 'تعديل باقة' : 'باقة جديدة')

@section('content')
    <form method="POST" action="{{ $bundle->exists ? route('company.bundles.update', ['company' => $currentCompany->slug, 'bundle' => $bundle]) : route('company.bundles.store', ['company' => $currentCompany->slug]) }}" class="grid gap-4 lg:grid-cols-3">
        @csrf
        @if ($bundle->exists) @method('PUT') @endif

        <div class="card space-y-4 p-5 lg:col-span-2">
            <div>
                <label class="label">اسم الباقة *</label>
                <input type="text" name="name_ar" value="{{ old('name_ar', $bundle->name_ar) }}" class="input" required>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">السعر الإجمالي *</label>
                    <input type="number" step="0.01" min="0" name="price" value="{{ old('price', $bundle->price) }}" class="input" required>
                </div>
                <label class="flex items-end gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $bundle->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-brand-600"> نشطة للبيع</label>
            </div>
            <div>
                <label class="label">الخدمات المشمولة *</label>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($services as $service)
                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <input type="checkbox" name="service_ids[]" value="{{ $service->id }}" @checked(in_array($service->id, old('service_ids', $bundle->services->pluck('id')->all()))) class="h-4 w-4 rounded border-slate-300 text-brand-600">
                            {{ $service->name_ar }}
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <button type="submit" class="btn btn-primary w-full py-3">حفظ الباقة</button>
            <a href="{{ route('company.bundles.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost w-full">رجوع</a>
        </div>
    </form>
@endsection