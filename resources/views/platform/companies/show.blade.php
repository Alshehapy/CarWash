@extends('layouts.platform')

@section('title', $company->name_ar)
@section('subtitle', 'ملف الشركة · '.$company->slug)

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('platform.companies.index') }}" class="text-sm text-slate-400 hover:text-white">← رجوع للشركات</a>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('company.login', ['company' => $company->slug]) }}" target="_blank" class="btn border border-white/10 text-slate-200 hover:bg-white/5">
                <i data-lucide="external-link" class="h-4 w-4"></i> بوابة الشركة
            </a>
            <form method="POST" action="{{ route('platform.companies.impersonate', $company) }}">
                @csrf
                <button type="submit" class="btn bg-violet-600 text-white hover:bg-violet-500">
                    <i data-lucide="log-in" class="h-4 w-4"></i> الدخول بالنيابة
                </button>
            </form>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'الفروع', 'value' => $company->branches_count, 'icon' => 'git-branch'],
            ['label' => 'المستخدمون', 'value' => $company->users_count, 'icon' => 'users'],
            ['label' => 'العملاء', 'value' => $company->customers_count, 'icon' => 'contact'],
            ['label' => 'الإيرادات', 'value' => number_format((float) $company->revenue, 2), 'icon' => 'wallet'],
        ] as $card)
            <div class="rounded-2xl border border-white/10 bg-slate-900 p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm text-slate-400">{{ $card['label'] }}</p>
                        <p class="mt-2 text-xl font-bold">{{ $card['value'] }}</p>
                    </div>
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-white/5 text-violet-300">
                        <i data-lucide="{{ $card['icon'] }}" class="h-5 w-5"></i>
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="rounded-2xl border border-white/10 bg-slate-900 p-5">
            <h2 class="font-bold">بيانات المنشأة</h2>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-400">الاسم</dt><dd>{{ $company->name_ar }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">المدينة</dt><dd>{{ $company->city ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">الرقم الضريبي</dt><dd dir="ltr">{{ $company->vat_number ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">السجل التجاري</dt><dd dir="ltr">{{ $company->cr_number ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">الهاتف</dt><dd dir="ltr">{{ $company->phone ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">الحالة</dt><dd><x-status-badge :status="$company->status" /></dd></div>
            </dl>

            <form method="POST" action="{{ route('platform.companies.status', $company) }}" class="mt-4 flex items-center gap-2">
                @csrf
                <select name="status" class="w-full rounded-xl border border-white/10 bg-slate-900 px-3 py-2 text-sm text-white">
                    <option value="active" @selected($company->status === 'active')>فعال</option>
                    <option value="trial" @selected($company->status === 'trial')>تجريبي</option>
                    <option value="suspended" @selected($company->status === 'suspended')>موقوف</option>
                </select>
                <button type="submit" class="btn bg-white/10 text-white hover:bg-white/20">تحديث</button>
            </form>

            <a href="{{ route('booking.portal', ['company' => $company->slug]) }}" target="_blank" class="btn mt-3 w-full border border-white/10 text-slate-300 hover:bg-white/5">
                <i data-lucide="calendar-check" class="h-4 w-4"></i> بوابة الحجز العامة
            </a>
        </div>

        <div class="rounded-2xl border border-white/10 bg-slate-900 p-5 lg:col-span-2">
            <h2 class="mb-3 font-bold">مستخدمو الشركة</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-white/5 text-sm">
                    <thead>
                        <tr class="text-right text-xs text-slate-400">
                            <th class="px-3 py-2">الاسم</th>
                            <th class="px-3 py-2">البريد</th>
                            <th class="px-3 py-2">الدور</th>
                            <th class="px-3 py-2">حد الخصم</th>
                            <th class="px-3 py-2">الحالة</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        @foreach ($users as $user)
                            <tr>
                                <td class="px-3 py-2 text-slate-200">{{ $user->name }}</td>
                                <td class="px-3 py-2 text-slate-400" dir="ltr">{{ $user->email }}</td>
                                <td class="px-3 py-2">
                                    @foreach ($user->roles as $role)
                                        <span class="badge bg-violet-500/15 text-violet-300">{{ $role->name }}</span>
                                    @endforeach
                                </td>
                                <td class="px-3 py-2 text-slate-300">{{ (float) $user->max_discount_percent }}%</td>
                                <td class="px-3 py-2">
                                    @if ($user->is_active)
                                        <span class="badge bg-emerald-500/15 text-emerald-300">نشط</span>
                                    @else
                                        <span class="badge bg-rose-500/15 text-rose-300">معطل</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <h2 class="mb-2 mt-5 font-bold">الفروع</h2>
            <div class="flex flex-wrap gap-2">
                @foreach ($branches as $branch)
                    <div class="rounded-xl border border-white/10 bg-white/5 px-3 py-2 text-sm">
                        <p class="font-semibold text-slate-200">{{ $branch->name }}</p>
                        <p class="text-[11px] text-slate-400">{{ $branch->type === 'warehouse' ? 'مستودع' : 'فرع' }} · {{ $branch->code }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection