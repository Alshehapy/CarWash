@extends('layouts.app')

@section('title', 'فاتورة شراء جديدة')

@section('content')
    @php
        $itemData = $items->map(fn ($item) => ['id' => $item->id, 'name' => $item->name_ar, 'cost' => (float) $item->cost_price])->values();
    @endphp
    <script>
        window.purchaseForm = function (list) {
            return {
                items: list,
                rows: [{ key: Date.now(), item_id: '', quantity: 1, unit_cost: 0 }],
                add() { this.rows.push({ key: Date.now() + Math.random(), item_id: '', quantity: 1, unit_cost: 0 }); },
                remove(index) { this.rows.splice(index, 1); if (!this.rows.length) this.add(); },
                price(id) { const item = this.items.find((entry) => String(entry.id) === String(id)); return item ? item.cost : 0; },
                lineTotal(row) { return (Number(row.quantity || 0) * Number(row.unit_cost || 0)); },
                get subtotal() { return this.rows.reduce((sum, row) => sum + this.lineTotal(row), 0); },
            };
        };
    </script>

    <form method="POST" action="{{ route('company.purchases.store', ['company' => $currentCompany->slug]) }}" x-data='purchaseForm(@json($itemData))'>
        @csrf
        <div class="card p-4">
            <div class="grid gap-3 sm:grid-cols-4">
                <div>
                    <label class="label">الموقع المستلم *</label>
                    <select name="branch_id" class="input" required>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">المورد</label>
                    <select name="supplier_id" class="input">
                        <option value="">بدون</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">التاريخ *</label>
                    <input type="date" name="date" value="{{ now()->toDateString() }}" class="input" required>
                </div>
                <div>
                    <label class="label">رقم فاتورة المورد</label>
                    <input type="text" name="supplier_invoice_no" class="input">
                </div>
            </div>
        </div>

        <div class="card mt-4 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="table-th">الصنف</th>
                            <th class="table-th">الكمية</th>
                            <th class="table-th">سعر الوحدة</th>
                            <th class="table-th">الإجمالي</th>
                            <th class="table-th"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <template x-for="(row, index) in rows" :key="row.key">
                            <tr>
                                <td class="table-td">
                                    <select :name="`rows[${index}][item_id]`" x-model="row.item_id" @change="row.unit_cost = price(row.item_id)" class="input" required>
                                        <option value="">اختر صنفاً</option>
                                        <template x-for="item in items" :key="item.id">
                                            <option :value="item.id" x-text="item.name"></option>
                                        </template>
                                    </select>
                                </td>
                                <td class="table-td"><input type="number" step="0.001" min="0.001" :name="`rows[${index}][quantity]`" x-model.number="row.quantity" class="input w-24" required></td>
                                <td class="table-td"><input type="number" step="0.01" min="0" :name="`rows[${index}][unit_cost]`" x-model.number="row.unit_cost" class="input w-28" required></td>
                                <td class="table-td font-semibold" x-text="lineTotal(row).toFixed(2)"></td>
                                <td class="table-td"><button type="button" @click="remove(index)" class="text-slate-300 hover:text-rose-500">✕</button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div class="flex items-center justify-between border-t border-slate-100 px-4 py-3">
                <button type="button" @click="add()" class="btn btn-ghost btn-sm">+ إضافة سطر</button>
                <p class="text-sm">المجموع: <span class="font-bold" x-text="subtotal.toFixed(2)"></span> ر.س</p>
            </div>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <div>
                <label class="label">خصم إجمالي</label>
                <input type="number" step="0.01" min="0" name="discount_amount" value="0" class="input">
            </div>
            <div>
                <label class="label">ملاحظات</label>
                <input type="text" name="notes" class="input">
            </div>
        </div>

        <div class="mt-4 flex gap-2">
            <button type="submit" class="btn btn-primary">حفظ كمسودة</button>
            <a href="{{ route('company.purchases.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost">رجوع</a>
        </div>
    </form>
@endsection