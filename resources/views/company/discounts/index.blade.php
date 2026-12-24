@extends('layouts.app')

@section('title', 'كوبونات الخصم')
@section('subtitle', 'أكواد ترويجية بنسبة أو مبلغ')

@section('content')
    <div class="flex justify-between">
        <a href="{{ route('company.services.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">الخدمات</a>
        @can('discounts.create')
            <a href="{{ route('company.discounts.create', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> كوبون جديد</a>
        @endcan
    </div>

    <div class="card mt-4 overflow-hidden">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50">
                <tr>
                    <th class="table-th">الكود</th>
                    <th class="table-th">القيمة</th>
                    <th class="table-th">الحد الأدنى</th>
                    <th class="table-th">الاستخدام</th>
                    <th class="table-th">ينتهي</th>
                    <th class="table-th">الحالة</th>
                    <th class="table-th"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse ($discounts as $discount)
                    <tr>
                        <td class="table-td font-mono font-bold">{{ $discount->code }}</td>
                        <td class="table-td">{{ $discount->type === 'percent' ? (float) $discount->value.'%' : number_format((float) $discount->value, 2).' ر.س' }}</td>
                        <td class="table-td">{{ number_format((float) $discount->min_order, 2) }}</td>
                        <td class="table-td text-xs text-slate-500">{{ $discount->used_count }} / {{ $discount->max_uses ?? '∞' }}</td>
                        <td class="table-td text-xs text-slate-500">{{ optional($discount->expires_at)->format('Y-m-d') ?? '—' }}</td>
                        <td class="table-td">@if($discount->is_active)<span class="badge bg-emerald-50 text-emerald-600">نشط</span>@else<span class="badge bg-slate-100 text-slate-500">موقوف</span>@endif</td>
                        <td class="table-td">
                            @can('discounts.delete')
                                <form method="POST" action="{{ route('company.discounts.destroy', ['company' => $currentCompany->slug, 'discount' => $discount]) }}" onsubmit="return confirm('حذف الكوبون؟')">
                                    @csrf @method('DELETE')
                                    <button class="text-slate-300 hover:text-rose-500"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10"><x-empty title="لا توجد كوبونات" icon="ticket-percent" /></td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-100 px-4 py-3">{{ $discounts->links() }}</div>
    </div>
@endsection