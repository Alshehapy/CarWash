@extends('layouts.app')

@section('title', 'المستخدمون والصلاحيات')
@section('subtitle', 'حسابات الدخول والأدوار وحدود الخصم')

@section('content')
    <div class="flex justify-end">
        @can('users.create')
            <a href="{{ route('company.users.create', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> مستخدم جديد</a>
        @endcan
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">المستخدم</th>
                        <th class="table-th">البريد</th>
                        <th class="table-th">الدور</th>
                        <th class="table-th">الفروع</th>
                        <th class="table-th">حد الخصم</th>
                        <th class="table-th">الحالة</th>
                        <th class="table-th"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($users as $user)
                        <tr>
                            <td class="table-td">
                                <div class="flex items-center gap-2">
                                    <span class="grid h-9 w-9 place-items-center rounded-full bg-brand-50 text-sm font-bold text-brand-700">{{ mb_substr($user->name, 0, 1) }}</span>
                                    <div>
                                        <p class="font-semibold text-slate-700">{{ $user->name }}</p>
                                        <p class="text-[11px] text-slate-400">{{ $user->job_title }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="table-td font-mono text-xs" dir="ltr">{{ $user->email }}</td>
                            <td class="table-td">
                                @foreach ($user->roles as $role)
                                    <span class="badge bg-violet-50 text-violet-700">{{ ['owner' => 'مالك', 'branch_manager' => 'مدير فرع', 'cashier' => 'كاشير', 'accountant' => 'محاسب', 'storekeeper' => 'أمين مخزن'][$role->name] ?? $role->name }}</span>
                                @endforeach
                            </td>
                            <td class="table-td text-xs text-slate-500">{{ $user->all_branches ? 'كل الفروع' : $user->branches->pluck('name')->join(' · ') }}</td>
                            <td class="table-td">{{ (float) $user->max_discount_percent }}%</td>
                            <td class="table-td">
                                @if ($user->is_active)<span class="badge bg-emerald-50 text-emerald-600">نشط</span>@else<span class="badge bg-rose-50 text-rose-600">معطل</span>@endif
                            </td>
                            <td class="table-td">
                                <div class="flex items-center gap-1">
                                    @can('users.update')
                                        <a href="{{ route('company.users.edit', ['company' => $currentCompany->slug, 'user' => $user]) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-brand-600"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                                    @endcan
                                    @can('users.delete')
                                        @if ($user->id !== auth()->id())
                                            <form method="POST" action="{{ route('company.users.destroy', ['company' => $currentCompany->slug, 'user' => $user]) }}" onsubmit="return confirm('حذف المستخدم؟')">
                                                @csrf @method('DELETE')
                                                <button class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                                            </form>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10"><x-empty title="لا يوجد مستخدمون" icon="users" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $users->links() }}</div>
    </div>
@endsection