@extends('layouts.app')

@section('title', 'سجل النشاط والرقابة')
@section('subtitle', 'كل الحركات الحساسة مع المستخدم والوقت وعنوان IP')

@section('content')
    <div class="card p-4">
        <form method="GET" class="grid gap-3 md:grid-cols-12">
            <div class="md:col-span-3">
                <label class="label">الوحدة</label>
                <select name="module" class="input">
                    <option value="">الكل</option>
                    @foreach ($modules as $module)
                        <option value="{{ $module }}" @selected(request('module') === $module)>{{ $module }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3">
                <label class="label">المستخدم</label>
                <select name="user_id" class="input">
                    <option value="">الكل</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected((string) request('user_id') === (string) $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="label">من</label>
                <input type="date" name="from" value="{{ request('from') }}" class="input">
            </div>
            <div class="md:col-span-2">
                <label class="label">إلى</label>
                <input type="date" name="to" value="{{ request('to') }}" class="input">
            </div>
            <div class="flex items-end md:col-span-2">
                <button class="btn btn-primary w-full">تصفية</button>
            </div>
        </form>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">الوقت</th>
                        <th class="table-th">المستخدم</th>
                        <th class="table-th">الإجراء</th>
                        <th class="table-th">الوحدة</th>
                        <th class="table-th">الوصف</th>
                        <th class="table-th">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="table-td text-xs text-slate-500">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                            <td class="table-td">{{ $log->user?->name ?? 'النظام' }}</td>
                            <td class="table-td"><span class="badge bg-slate-100 text-slate-600 font-mono text-[11px]">{{ $log->action }}</span></td>
                            <td class="table-td text-xs text-slate-500">{{ $log->module ?? '—' }}</td>
                            <td class="table-td text-xs">{{ $log->description ?? '—' }}</td>
                            <td class="table-td font-mono text-[11px] text-slate-400" dir="ltr">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10"><x-empty title="لا توجد سجلات" icon="history" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $logs->links() }}</div>
    </div>
@endsection