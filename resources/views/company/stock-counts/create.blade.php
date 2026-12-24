@extends('layouts.app')

@section('title', 'سند جرد جديد')

@section('content')
    <form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4">
        <div>
            <label class="label">الموقع</label>
            <select name="branch" class="input w-56" onchange="this.form.submit()">
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected($branchId === $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>
        <p class="text-xs text-slate-400">اختر الموقع لعرض الأرصدة المتوقعة.</p>
    </form>

    <form method="POST" action="{{ route('company.stock-counts.store', ['company' => $currentCompany->slug]) }}">
        @csrf
        <div class="card p-4">
            <div class="grid gap-3 sm:grid-cols-3">
                <div>
                    <label class="label">الموقع *</label>
                    <select name="branch_id" class="input" required>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected($branchId === $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">نوع الجرد *</label>
                    <select name="type" class="input">
                        @foreach (['weekly' => 'أسبوعي', 'monthly' => 'شهري', 'surprise' => 'مفاجئ', 'year_end' => 'سنوي', 'opening' => 'افتتاحي'] as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">تاريخ الجرد *</label>
                    <input type="date" name="count_date" value="{{ now()->toDateString() }}" class="input" required>
                </div>
            </div>
        </div>

        <div class="card mt-4 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="table-th">الصنف</th>
                            <th class="table-th">الرصيد المتوقع</th>
                            <th class="table-th">الرصيد المعدود</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse ($items as $item)
                            @php $expected = (float) optional($item->stockBalances->first())->quantity; @endphp
                            <tr>
                                <td class="table-td font-semibold">{{ $item->name_ar }}</td>
                                <td class="table-td text-slate-500">{{ number_format($expected, 3) }}</td>
                                <td class="table-td">
                                    <input type="number" step="0.001" min="0" name="counted[{{ $item->id }}]" value="{{ $expected }}" class="input w-32">
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-10"><x-empty title="لا توجد أصناف للجرد" description="أضف مواد رئيسية أو عُهداً أولاً." icon="clipboard-list" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            <label class="label">ملاحظات</label>
            <textarea name="notes" rows="2" class="input"></textarea>
        </div>

        <div class="mt-4 flex gap-2">
            <button type="submit" class="btn btn-primary">حفظ كمسودة</button>
            <a href="{{ route('company.stock-counts.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost">رجوع</a>
        </div>
    </form>
@endsection