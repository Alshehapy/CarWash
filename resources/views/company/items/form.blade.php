@extends('layouts.app')

@section('title', $item->exists ? 'تعديل صنف' : 'صنف جديد')

@section('content')
    <form method="POST" action="{{ $item->exists ? route('company.items.update', ['company' => $currentCompany->slug, 'item' => $item]) : route('company.items.store', ['company' => $currentCompany->slug]) }}" class="grid gap-4 lg:grid-cols-3">
        @csrf
        @if ($item->exists) @method('PUT') @endif

        <div class="card p-5 lg:col-span-2">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">الكود *</label>
                    <input type="text" name="code" value="{{ old('code', $item->code) }}" class="input" required>
                </div>
                <div>
                    <label class="label">الاسم *</label>
                    <input type="text" name="name_ar" value="{{ old('name_ar', $item->name_ar) }}" class="input" required>
                </div>
                <div>
                    <label class="label">التصنيف *</label>
                    <select name="item_class" class="input">
                        @foreach (['main' => 'مادة رئيسية (جرد دوري)', 'simple' => 'عهدة بسيطة (صرف يدوي)', 'retail' => 'منتج تجزئة (خصم آلي)'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('item_class', $item->item_class) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">فئة الصنف</label>
                    <select name="category_id" class="input">
                        <option value="">بدون</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', $item->category_id) === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">وحدة القياس</label>
                    <select name="unit_id" class="input">
                        <option value="">بدون</option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}" @selected((string) old('unit_id', $item->unit_id) === (string) $unit->id)>{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">حد الطلب الأدنى</label>
                    <input type="number" step="0.01" min="0" name="min_stock" value="{{ old('min_stock', $item->min_stock) }}" class="input">
                </div>
                <div>
                    <label class="label">كمية إعادة الطلب</label>
                    <input type="number" step="0.01" min="0" name="reorder_qty" value="{{ old('reorder_qty', $item->reorder_qty) }}" class="input">
                </div>
                <div>
                    <label class="label">تكلفة الوحدة</label>
                    <input type="number" step="0.01" min="0" name="cost_price" value="{{ old('cost_price', $item->cost_price) }}" class="input">
                </div>
                <div>
                    <label class="label">سعر البيع (للتجزئة)</label>
                    <input type="number" step="0.01" min="0" name="sale_price" value="{{ old('sale_price', $item->sale_price) }}" class="input">
                </div>
                <div>
                    <label class="label">أجزاء الماء (للمركّز)</label>
                    <input type="number" step="0.01" min="0" name="dilution_water_parts" value="{{ old('dilution_water_parts', $item->dilution_water_parts) }}" class="input">
                </div>
                <div class="flex items-end gap-4">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_diluted" value="1" @checked(old('is_diluted', $item->is_diluted)) class="h-4 w-4 rounded border-slate-300 text-brand-600"> مادة مركّزة</label>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-brand-600"> نشط</label>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <button type="submit" class="btn btn-primary w-full py-3">حفظ الصنف</button>
            <a href="{{ route('company.items.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost w-full">رجوع</a>
        </div>
    </form>
@endsection