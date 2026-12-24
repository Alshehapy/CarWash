@extends('layouts.app')

@section('title', 'العملاء')
@section('subtitle', 'السجل الرقمي الموحد لعملاء المغسلة')

@section('content')
    <div class="card p-4">
        <form method="GET" class="flex flex-col gap-2 sm:flex-row">
            <input type="text" name="search" value="{{ request('search') }}" class="input" placeholder="ابحث بالاسم أو الجوال أو رقم اللوحة">
            <button type="submit" class="btn btn-primary">
                <i data-lucide="search" class="h-4 w-4"></i> بحث
            </button>
            <a href="{{ route('company.customers.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost">تفريغ</a>
        </form>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">العميل</th>
                        <th class="table-th">الجوال</th>
                        <th class="table-th">السيارات</th>
                        <th class="table-th">المحفظة</th>
                        <th class="table-th">نقاط الولاء</th>
                        <th class="table-th">الاشتراكات</th>
                        <th class="table-th">الفواتير</th>
                        <th class="table-th"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 bg-white">
                    @forelse ($customers as $customer)
                        <tr class="hover:bg-slate-50/60">
                            <td class="table-td">
                                <div class="flex items-center gap-2">
                                    <span class="grid h-9 w-9 place-items-center rounded-full bg-brand-50 text-sm font-bold text-brand-700">{{ mb_substr($customer->name, 0, 1) }}</span>
                                    <span class="font-semibold text-slate-700">{{ $customer->name }}</span>
                                </div>
                            </td>
                            <td class="table-td font-mono text-xs" dir="ltr">{{ $customer->phone }}</td>
                            <td class="table-td">{{ $customer->vehicles_count }}</td>
                            <td class="table-td font-semibold {{ (float) $customer->wallet_balance > 0 ? 'text-emerald-600' : 'text-slate-400' }}">{{ number_format((float) $customer->wallet_balance, 2) }}</td>
                            <td class="table-td"><span class="badge bg-amber-50 text-amber-700">{{ $customer->loyalty_points }}</span></td>
                            <td class="table-td">{{ $customer->subscriptions->where('status', 'active')->count() }}</td>
                            <td class="table-td">{{ $customer->invoices_count }}</td>
                            <td class="table-td">
                                <a href="{{ route('company.customers.show', ['company' => $currentCompany->slug, 'customer' => $customer]) }}" class="btn btn-ghost btn-sm">عرض</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10"><x-empty title="لا يوجد عملاء" description="سيظهر العملاء هنا بعد أول عملية بيع أو حجز." icon="users" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $customers->links() }}</div>
    </div>
@endsection