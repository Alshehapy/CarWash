@extends('layouts.platform')

@section('title', 'الشركات والاشتراكات')
@section('subtitle', 'إدارة الشركات المشتركة في المنصة')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <p class="text-sm text-slate-400">إجمالي {{ $companies->total() }} شركة</p>
        <a href="{{ route('platform.companies.create') }}" class="btn bg-violet-600 text-white hover:bg-violet-500">
            <i data-lucide="plus" class="h-4 w-4"></i> شركة جديدة
        </a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-white/10 bg-slate-900">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-white/5">
                <thead>
                    <tr class="text-right text-xs uppercase text-slate-400">
                        <th class="px-4 py-3">الشركة</th>
                        <th class="px-4 py-3">الفروع</th>
                        <th class="px-4 py-3">المستخدمون</th>
                        <th class="px-4 py-3">الفواتير</th>
                        <th class="px-4 py-3">الإيرادات</th>
                        <th class="px-4 py-3">الحالة</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse ($companies as $company)
                        <tr class="text-sm hover:bg-white/5">
                            <td class="px-4 py-3">
                                <a href="{{ route('platform.companies.show', $company) }}" class="font-semibold text-white hover:text-violet-300">{{ $company->name_ar }}</a>
                                <span class="block text-[11px] text-slate-400">{{ $company->slug }} · {{ $company->city }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-300">{{ $company->branches_count }}</td>
                            <td class="px-4 py-3 text-slate-300">{{ $company->users_count }}</td>
                            <td class="px-4 py-3 text-slate-300">{{ $company->invoices_count }}</td>
                            <td class="px-4 py-3 font-semibold text-emerald-300">{{ number_format((float) $company->revenue, 2) }}</td>
                            <td class="px-4 py-3"><x-status-badge :status="$company->status" /></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-1">
                                    <a href="{{ route('platform.companies.show', $company) }}" class="rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white" title="عرض">
                                        <i data-lucide="eye" class="h-4 w-4"></i>
                                    </a>
                                    <form method="POST" action="{{ route('platform.companies.impersonate', $company) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-violet-300" title="دخول بالنيابة">
                                            <i data-lucide="log-in" class="h-4 w-4"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-slate-400">لا توجد شركات بعد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-white/10 px-4 py-3">{{ $companies->links() }}</div>
    </div>
@endsection