@extends('layouts.app')

@section('title', 'خطط الاشتراكات')
@section('subtitle', 'باقات الزيارات المتكررة')

@section('content')
    <div class="flex justify-end">
        @can('subscriptions.create')
            <a href="{{ route('company.plans.create', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> خطة جديدة</a>
        @endcan
    </div>

    <div class="card mt-4 overflow-hidden">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50">
                <tr>
                    <th class="table-th">الخطة</th>
                    <th class="table-th">السعر</th>
                    <th class="table-th">الزيارات</th>
                    <th class="table-th">الصلاحية</th>
                    <th class="table-th">المشتركون</th>
                    <th class="table-th">الخدمات</th>
                    <th class="table-th"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse ($plans as $plan)
                    <tr>
                        <td class="table-td font-semibold">{{ $plan->name }}</td>
                        <td class="table-td">{{ number_format((float) $plan->price, 2) }}</td>
                        <td class="table-td">{{ $plan->visits_count }}</td>
                        <td class="table-td text-xs text-slate-500">{{ $plan->validity_days }} يوم</td>
                        <td class="table-td">{{ $plan->subscriptions_count }}</td>
                        <td class="table-td text-xs text-slate-500">{{ $plan->services->pluck('name_ar')->join(' · ') }}</td>
                        <td class="table-td">
                            <div class="flex items-center gap-1">
                                @can('subscriptions.update')
                                    <a href="{{ route('company.plans.edit', ['company' => $currentCompany->slug, 'plan' => $plan]) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-brand-600"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                                @endcan
                                @can('subscriptions.delete')
                                    <form method="POST" action="{{ route('company.plans.destroy', ['company' => $currentCompany->slug, 'plan' => $plan]) }}" onsubmit="return confirm('حذف الخطة؟')">
                                        @csrf @method('DELETE')
                                        <button class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10"><x-empty title="لا توجد خطط" icon="ticket" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection