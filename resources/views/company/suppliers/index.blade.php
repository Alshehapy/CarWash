@extends('layouts.app')

@section('title', 'الموردون')
@section('subtitle', 'بيانات الموردين وفواتير الشراء')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('company.purchases.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost btn-sm">فواتير الشراء</a>
        @can('purchases.create')
            <a href="{{ route('company.suppliers.create', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> مورد جديد</a>
        @endcan
    </div>

    <div class="card mt-4 overflow-hidden">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50">
                <tr>
                    <th class="table-th">المورد</th>
                    <th class="table-th">الهاتف</th>
                    <th class="table-th">البريد</th>
                    <th class="table-th">الرقم الضريبي</th>
                    <th class="table-th">الفواتير</th>
                    <th class="table-th"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse ($suppliers as $supplier)
                    <tr>
                        <td class="table-td font-semibold">{{ $supplier->name }}</td>
                        <td class="table-td font-mono text-xs" dir="ltr">{{ $supplier->phone ?? '—' }}</td>
                        <td class="table-td text-xs" dir="ltr">{{ $supplier->email ?? '—' }}</td>
                        <td class="table-td font-mono text-xs" dir="ltr">{{ $supplier->vat_number ?? '—' }}</td>
                        <td class="table-td">{{ $supplier->purchase_invoices_count }}</td>
                        <td class="table-td">
                            <div class="flex items-center gap-1">
                                @can('purchases.update')
                                    <a href="{{ route('company.suppliers.edit', ['company' => $currentCompany->slug, 'supplier' => $supplier]) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-brand-600"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                                @endcan
                                @can('purchases.delete')
                                    <form method="POST" action="{{ route('company.suppliers.destroy', ['company' => $currentCompany->slug, 'supplier' => $supplier]) }}" onsubmit="return confirm('حذف المورد؟')">
                                        @csrf @method('DELETE')
                                        <button class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10"><x-empty title="لا يوجد موردون" icon="truck" /></td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-100 px-4 py-3">{{ $suppliers->links() }}</div>
    </div>
@endsection