@extends('layouts.app')

@section('title', 'أمر نقل جديد')

@section('content')
    @php
        $itemData = $items->map(fn ($item) => ['id' => $item->id, 'name' => $item->name_ar])->values();
    @endphp
    <script>
        window.transferForm = function (list) {
            return {
                items: list,
                rows: [{ key: Date.now(), item_id: '', quantity: 1 }],
                add() { this.rows.push({ key: Date.now() + Math.random(), item_id: '', quantity: 1 }); },
                remove(index) { this.rows.splice(index, 1); if (!this.rows.length) this.add(); },
            };
        };
    </script>

    <form method="POST" action="{{ route('company.transfers.store', ['company' => $currentCompany->slug]) }}" x-data='transferForm(@json($itemData))'>
        @csrf
        <div class="card grid gap-3 p-4 sm:grid-cols-3">
            <div>
                <label class="label">من موقع *</label>
                <select name="from_branch_id" class="input" required>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">إلى موقع *</label>
                <select name="to_branch_id" class="input" required>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">ملاحظات</label>
                <input type="text" name="notes" class="input">
            </div>
        </div>

        <div class="card mt-4 overflow-hidden">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">الصنف</th>
                        <th class="table-th">الكمية</th>
                        <th class="table-th"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <template x-for="(row, index) in rows" :key="row.key">
                        <tr>
                            <td class="table-td">
                                <select :name="`rows[${index}][item_id]`" x-model="row.item_id" class="input" required>
                                    <option value="">اختر صنفاً</option>
                                    <template x-for="item in items" :key="item.id">
                                        <option :value="item.id" x-text="item.name"></option>
                                    </template>
                                </select>
                            </td>
                            <td class="table-td"><input type="number" step="0.001" min="0.001" :name="`rows[${index}][quantity]`" x-model.number="row.quantity" class="input w-28" required></td>
                            <td class="table-td"><button type="button" @click="remove(index)" class="text-slate-300 hover:text-rose-500">✕</button></td>
                        </tr>
                    </template>
                </tbody>
            </table>
            <div class="border-t border-slate-100 px-4 py-3">
                <button type="button" @click="add()" class="btn btn-ghost btn-sm">+ إضافة سطر</button>
            </div>
        </div>

        <div class="mt-4 flex gap-2">
            <button type="submit" class="btn btn-primary">إنشاء أمر النقل</button>
            <a href="{{ route('company.transfers.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost">رجوع</a>
        </div>
    </form>
@endsection