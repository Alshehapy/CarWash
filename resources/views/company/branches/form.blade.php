@extends('layouts.app')

@section('title', $branch->exists ? 'تعديل فرع' : 'فرع جديد')

@section('content')
    <form method="POST" action="{{ $branch->exists ? route('company.branches.update', ['company' => $currentCompany->slug, 'branch' => $branch]) : route('company.branches.store', ['company' => $currentCompany->slug]) }}" class="grid gap-4 lg:grid-cols-3">
        @csrf
        @if ($branch->exists) @method('PUT') @endif

        <div class="card p-5 lg:col-span-2">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">اسم الموقع *</label>
                    <input type="text" name="name" value="{{ old('name', $branch->name) }}" class="input" required>
                </div>
                <div>
                    <label class="label">الرمز *</label>
                    <input type="text" name="code" value="{{ old('code', $branch->code) }}" class="input" dir="ltr" required>
                </div>
                <div>
                    <label class="label">النوع *</label>
                    <select name="type" class="input">
                        <option value="branch" @selected(old('type', $branch->type) === 'branch')>فرع تشغيلي</option>
                        <option value="warehouse" @selected(old('type', $branch->type) === 'warehouse')>مستودع تخزيني</option>
                    </select>
                </div>
                <div>
                    <label class="label">بادئة الفواتير *</label>
                    <input type="text" name="invoice_prefix" value="{{ old('invoice_prefix', $branch->invoice_prefix) }}" class="input" dir="ltr" required>
                </div>
                <div>
                    <label class="label">الهاتف</label>
                    <input type="text" name="phone" value="{{ old('phone', $branch->phone) }}" class="input" dir="ltr">
                </div>
                <div>
                    <label class="label">السعة الاستيعابية (سيارات)</label>
                    <input type="number" min="0" name="capacity" value="{{ old('capacity', $branch->capacity) }}" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="label">العنوان</label>
                    <textarea name="address" rows="2" class="input">{{ old('address', $branch->address) }}</textarea>
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $branch->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-brand-600"> نشط</label>
            </div>
        </div>

        <div class="space-y-4">
            <button type="submit" class="btn btn-primary w-full py-3">حفظ الموقع</button>
            <a href="{{ route('company.branches.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost w-full">رجوع</a>
        </div>
    </form>
@endsection