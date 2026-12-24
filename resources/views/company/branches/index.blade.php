@extends('layouts.app')

@section('title', 'الفروع والمستودعات')
@section('subtitle', 'إدارة المواقع التشغيلية وسعاتها')

@section('content')
    <div class="flex justify-end">
        @can('branches.create')
            <a href="{{ route('company.branches.create', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> فرع جديد</a>
        @endcan
    </div>

    <div class="card mt-4 overflow-hidden">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50">
                <tr>
                    <th class="table-th">الموقع</th>
                    <th class="table-th">الرمز</th>
                    <th class="table-th">النوع</th>
                    <th class="table-th">السعة</th>
                    <th class="table-th">الفواتير</th>
                    <th class="table-th">المستخدمون</th>
                    <th class="table-th">الحالة</th>
                    <th class="table-th"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse ($branches as $branch)
                    <tr>
                        <td class="table-td font-semibold">{{ $branch->name }}</td>
                        <td class="table-td font-mono text-xs">{{ $branch->code }}</td>
                        <td class="table-td text-xs">{{ $branch->type === 'warehouse' ? 'مستودع' : 'فرع تشغيلي' }}</td>
                        <td class="table-td">{{ $branch->capacity }}</td>
                        <td class="table-td">{{ $branch->invoices_count }}</td>
                        <td class="table-td">{{ $branch->users_count }}</td>
                        <td class="table-td">@if($branch->is_active)<span class="badge bg-emerald-50 text-emerald-600">نشط</span>@else<span class="badge bg-slate-100 text-slate-500">معلق</span>@endif</td>
                        <td class="table-td">
                            <div class="flex items-center gap-1">
                                @can('branches.update')
                                    <a href="{{ route('company.branches.edit', ['company' => $currentCompany->slug, 'branch' => $branch]) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-brand-600"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                                @endcan
                                @can('branches.delete')
                                    <form method="POST" action="{{ route('company.branches.destroy', ['company' => $currentCompany->slug, 'branch' => $branch]) }}" onsubmit="return confirm('حذف/تعطيل الفرع؟')">
                                        @csrf @method('DELETE')
                                        <button class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10"><x-empty title="لا توجد فروع" icon="store" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection