@extends('layouts.app')

@section('title', 'الإعدادات')
@section('subtitle', 'بيانات المنشأة والفوترة والضريبة')

@section('content')
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card p-5 lg:col-span-2">
            <h2 class="font-bold text-slate-800">بيانات المنشأة</h2>
            <form method="POST" action="{{ route('company.settings.update', ['company' => $currentCompany->slug]) }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                @csrf
                @method('PUT')

                <div class="sm:col-span-2">
                    <label class="label">الاسم التجاري (عربي)</label>
                    <input type="text" name="name_ar" value="{{ old('name_ar', $company->name_ar) }}" class="input" required>
                </div>
                <div class="sm:col-span-2">
                    <label class="label">الاسم بالإنجليزية</label>
                    <input type="text" name="name_en" value="{{ old('name_en', $company->name_en) }}" class="input">
                </div>
                <div>
                    <label class="label">الرقم الضريبي</label>
                    <input type="text" name="vat_number" value="{{ old('vat_number', $company->vat_number) }}" class="input" dir="ltr">
                </div>
                <div>
                    <label class="label">السجل التجاري</label>
                    <input type="text" name="cr_number" value="{{ old('cr_number', $company->cr_number) }}" class="input" dir="ltr">
                </div>
                <div>
                    <label class="label">الهاتف</label>
                    <input type="text" name="phone" value="{{ old('phone', $company->phone) }}" class="input" dir="ltr">
                </div>
                <div>
                    <label class="label">البريد الإلكتروني</label>
                    <input type="email" name="email" value="{{ old('email', $company->email) }}" class="input" dir="ltr">
                </div>
                <div>
                    <label class="label">المدينة</label>
                    <input type="text" name="city" value="{{ old('city', $company->city) }}" class="input">
                </div>
                <div>
                    <label class="label">الحي</label>
                    <input type="text" name="district" value="{{ old('district', $company->district) }}" class="input">
                </div>
                <div>
                    <label class="label">الشارع</label>
                    <input type="text" name="street_name" value="{{ old('street_name', $company->street_name) }}" class="input">
                </div>
                <div>
                    <label class="label">رقم المبنى</label>
                    <input type="text" name="building_number" value="{{ old('building_number', $company->building_number) }}" class="input">
                </div>
                <div>
                    <label class="label">الرمز البريدي</label>
                    <input type="text" name="postal_code" value="{{ old('postal_code', $company->postal_code) }}" class="input">
                </div>
                <div>
                    <label class="label">الرقم الإضافي</label>
                    <input type="text" name="additional_number" value="{{ old('additional_number', $company->additional_number) }}" class="input">
                </div>

                <div class="sm:col-span-2 border-t border-slate-100 pt-4">
                    <h3 class="text-sm font-bold text-slate-700">الإعدادات المالية</h3>
                </div>
                <div>
                    <label class="label">العملة</label>
                    <input type="text" name="currency" value="{{ old('currency', $company->currency) }}" class="input" dir="ltr">
                </div>
                <div>
                    <label class="label">نسبة ضريبة القيمة المضافة %</label>
                    <input type="number" step="0.01" name="vat_rate" value="{{ old('vat_rate', $company->vat_rate) }}" class="input">
                </div>
                <div>
                    <label class="label">الخصم العام %</label>
                    <input type="number" step="0.01" name="global_discount_percent" value="{{ old('global_discount_percent', $company->global_discount_percent) }}" class="input">
                </div>
                <label class="flex items-center gap-2 self-end text-sm text-slate-600">
                    <input type="checkbox" name="allow_negative_stock" value="1" @checked($company->allow_negative_stock) class="h-4 w-4 rounded border-slate-300 text-brand-600">
                    السماح بالرصيد السالب للمخزون
                </label>

                <div class="sm:col-span-2">
                    <button type="submit" class="btn btn-primary">
                        <i data-lucide="save" class="h-4 w-4"></i> حفظ الإعدادات
                    </button>
                </div>
            </form>
        </div>

        <div class="space-y-4">
            <div class="card p-5">
                <h3 class="font-bold text-slate-800">رابط الحجز العام</h3>
                <p class="mt-2 break-all rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500" dir="ltr">{{ route('booking.portal', ['company' => $company->slug]) }}</p>
                <a href="{{ route('booking.portal', ['company' => $company->slug]) }}" target="_blank" class="btn btn-ghost btn-sm mt-3">فتح البوابة</a>
            </div>

            <div class="card p-5">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-slate-800">الفروع والمستودعات</h3>
                    @can('branches.view')
                        <a href="{{ route('company.branches.index', ['company' => $currentCompany->slug]) }}" class="text-xs font-semibold text-brand-600 hover:underline">إدارة</a>
                    @endcan
                </div>
                <div class="mt-3 space-y-2">
                    @foreach ($branches as $branch)
                        <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2 text-sm">
                            <div>
                                <p class="font-semibold text-slate-700">{{ $branch->name }}</p>
                                <p class="text-[11px] text-slate-400">{{ $branch->type === 'warehouse' ? 'مستودع' : 'فرع تشغيلي' }} · {{ $branch->code }}</p>
                            </div>
                            @if ($branch->is_active)
                                <span class="badge bg-emerald-50 text-emerald-600">نشط</span>
                            @else
                                <span class="badge bg-slate-100 text-slate-500">معلق</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection