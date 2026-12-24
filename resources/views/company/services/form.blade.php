@extends('layouts.app')

@section('title', $service->exists ? 'تعديل خدمة' : 'خدمة جديدة')
@section('subtitle', 'الأسعار والتوفر حسب فئة السيارة')

@section('content')
    @php
        $materialRows = $service->materials->map(fn ($m) => [
            'item_id' => (string) $m->item_id,
            'vehicle_class_id' => (string) ($m->vehicle_class_id ?? ''),
            'quantity' => (float) $m->quantity,
        ])->values();
        $itemData = $items->map(fn ($i) => ['id' => $i->id, 'name' => $i->name_ar])->values();
        $classData = $classes->map(fn ($c) => ['id' => $c->id, 'name' => $c->name_ar])->values();
    @endphp
    <script>
        window.serviceForm = function (items, classes, initial) {
            return {
                items: items,
                classes: classes,
                rows: initial,
                add() { this.rows.push({ item_id: '', vehicle_class_id: '', quantity: 1 }); },
                remove(index) { this.rows.splice(index, 1); },
            };
        };
    </script>

    <form method="POST" action="{{ $service->exists ? route('company.services.update', ['company' => $currentCompany->slug, 'service' => $service]) : route('company.services.store', ['company' => $currentCompany->slug]) }}" class="grid gap-4 lg:grid-cols-3" x-data='serviceForm(@json($itemData), @json($classData), @json($materialRows))'>
        @csrf
        @if ($service->exists) @method('PUT') @endif

        <div class="card p-5 lg:col-span-2">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label">اسم الخدمة *</label>
                    <input type="text" name="name_ar" value="{{ old('name_ar', $service->name_ar) }}" class="input" required>
                </div>
                <div>
                    <label class="label">التصنيف</label>
                    <select name="category_id" class="input">
                        <option value="">بدون تصنيف</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', $service->category_id) === (string) $category->id)>{{ $category->name_ar }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">النوع</label>
                    <select name="type" class="input">
                        <option value="service" @selected(old('type', $service->type) === 'service')>خدمة رئيسية</option>
                        <option value="addon" @selected(old('type', $service->type) === 'addon')>إضافة</option>
                    </select>
                </div>
                <div>
                    <label class="label">المدة (دقيقة)</label>
                    <input type="number" name="duration_minutes" min="1" value="{{ old('duration_minutes', $service->duration_minutes ?? 30) }}" class="input">
                </div>
                <div class="flex items-end gap-4">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-brand-600"> نشطة</label>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="show_online" value="1" @checked(old('show_online', $service->show_online ?? true)) class="h-4 w-4 rounded border-slate-300 text-brand-600"> تظهر بالحجز</label>
                </div>
            </div>

            <h3 class="mt-6 border-t border-slate-100 pt-4 text-sm font-bold text-slate-700">الأسعار والتوفر حسب الفئة</h3>
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-xs text-slate-400">
                            <th class="py-2 text-right">الفئة</th>
                            <th class="py-2 text-right">السعر (ر.س)</th>
                            <th class="py-2 text-right">متاحة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($classes as $class)
                            @php
                                $price = old('prices.'.$class->id, $service->prices->firstWhere('vehicle_class_id', $class->id)?->price);
                                $available = old('available.'.$class->id, $service->availability->firstWhere('vehicle_class_id', $class->id)?->is_available ?? true);
                            @endphp
                            <tr class="border-t border-slate-100">
                                <td class="py-2 font-medium text-slate-700">{{ $class->name_ar }}</td>
                                <td class="py-2"><input type="number" step="0.01" min="0" name="prices[{{ $class->id }}]" value="{{ $price }}" class="input w-32"></td>
                                <td class="py-2"><input type="checkbox" name="available[]" value="{{ $class->id }}" @checked($available) class="h-4 w-4 rounded border-slate-300 text-brand-600"></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-4">
            <button type="submit" class="btn btn-primary w-full py-3"><i data-lucide="save" class="h-4 w-4"></i> حفظ الخدمة</button>
            <a href="{{ route('company.services.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost w-full">رجوع</a>
            <div class="card p-4 text-xs text-slate-500">
                <p class="font-semibold text-slate-600">ملاحظة</p>
                <p class="mt-1">السعر يُحسب للفئة المحددة. يمكن لاحقاً إضافة أسعار خاصة بالفرع من محرك التسعير.</p>
            </div>
        </div>

        <div class="card p-5 lg:col-span-3">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-700">وصفة الاستهلاك التقديرية</h3>
                    <p class="text-xs text-slate-400">تُستخدم لحساب تكلفة الخدمة التقديرية فقط (لا تخصم المخزون آلياً).</p>
                </div>
                <button type="button" @click="add()" class="btn btn-ghost btn-sm">+ مادة</button>
            </div>
            <div class="mt-3 space-y-2">
                <template x-for="(row, index) in rows" :key="index">
                    <div class="grid gap-2 sm:grid-cols-12">
                        <div class="sm:col-span-5">
                            <select :name="`materials[${index}][item_id]`" x-model="row.item_id" class="input">
                                <option value="">اختر مادة</option>
                                <template x-for="item in items" :key="item.id">
                                    <option :value="item.id" x-text="item.name"></option>
                                </template>
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <select :name="`materials[${index}][vehicle_class_id]`" x-model="row.vehicle_class_id" class="input">
                                <option value="">كل الفئات</option>
                                <template x-for="cls in classes" :key="cls.id">
                                    <option :value="cls.id" x-text="cls.name"></option>
                                </template>
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <input type="number" step="0.001" min="0" :name="`materials[${index}][quantity]`" x-model.number="row.quantity" class="input" placeholder="الكمية">
                        </div>
                        <div class="flex items-center sm:col-span-1">
                            <button type="button" @click="remove(index)" class="text-slate-300 hover:text-rose-500">✕</button>
                        </div>
                    </div>
                </template>
                <p x-show="rows.length === 0" class="text-xs text-slate-400">لا توجد مواد مضافة.</p>
            </div>
        </div>
    </form>
@endsection