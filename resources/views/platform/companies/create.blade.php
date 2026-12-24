@extends('layouts.platform')

@section('title', 'إنشاء شركة جديدة')
@section('subtitle', 'سيتم إنشاء فرع أول وحساب مالك الشركة تلقائياً')

@section('content')
    @php
        $field = 'w-full rounded-xl border border-white/10 bg-slate-900 px-3 py-2 text-sm text-white placeholder-slate-500 outline-none focus:border-violet-500 focus:ring-2 focus:ring-violet-500/20';
        $label = 'mb-1 block text-sm font-medium text-slate-300';
    @endphp

    <form method="POST" action="{{ route('platform.companies.store') }}" class="grid gap-4 lg:grid-cols-3">
        @csrf

        <div class="rounded-2xl border border-white/10 bg-slate-900 p-5 lg:col-span-2">
            <h2 class="mb-4 font-bold">بيانات المنشأة</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="{{ $label }}">الاسم التجاري (عربي) *</label>
                    <input type="text" name="name_ar" value="{{ old('name_ar') }}" class="{{ $field }}" required>
                </div>
                <div>
                    <label class="{{ $label }}">الاسم بالإنجليزية</label>
                    <input type="text" name="name_en" value="{{ old('name_en') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="{{ $label }}">المعرّف (slug) *</label>
                    <input type="text" name="slug" value="{{ old('slug') }}" class="{{ $field }}" dir="ltr" placeholder="my-carwash" required>
                </div>
                <div>
                    <label class="{{ $label }}">الرقم الضريبي</label>
                    <input type="text" name="vat_number" value="{{ old('vat_number') }}" class="{{ $field }}" dir="ltr">
                </div>
                <div>
                    <label class="{{ $label }}">السجل التجاري</label>
                    <input type="text" name="cr_number" value="{{ old('cr_number') }}" class="{{ $field }}" dir="ltr">
                </div>
                <div>
                    <label class="{{ $label }}">المدينة</label>
                    <input type="text" name="city" value="{{ old('city') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="{{ $label }}">الهاتف</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" class="{{ $field }}" dir="ltr">
                </div>
                <div class="sm:col-span-2">
                    <label class="{{ $label }}">البريد الإلكتروني</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="{{ $field }}" dir="ltr">
                </div>
                <div>
                    <label class="{{ $label }}">حالة الاشتراك *</label>
                    <select name="status" class="{{ $field }}">
                        <option value="trial" @selected(old('status') === 'trial')>تجريبي</option>
                        <option value="active" @selected(old('status') === 'active')>فعال</option>
                        <option value="suspended" @selected(old('status') === 'suspended')>موقوف</option>
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}">اسم الفرع الأول *</label>
                    <input type="text" name="branch_name" value="{{ old('branch_name') }}" class="{{ $field }}" required>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <div class="rounded-2xl border border-white/10 bg-slate-900 p-5">
                <h2 class="mb-4 font-bold">حساب مالك الشركة</h2>
                <div class="space-y-4">
                    <div>
                        <label class="{{ $label }}">الاسم *</label>
                        <input type="text" name="owner_name" value="{{ old('owner_name') }}" class="{{ $field }}" required>
                    </div>
                    <div>
                        <label class="{{ $label }}">البريد الإلكتروني *</label>
                        <input type="email" name="owner_email" value="{{ old('owner_email') }}" class="{{ $field }}" dir="ltr" required>
                    </div>
                    <div>
                        <label class="{{ $label }}">كلمة المرور *</label>
                        <input type="text" name="owner_password" value="{{ old('owner_password', 'password') }}" class="{{ $field }}" dir="ltr" required minlength="6">
                    </div>
                </div>
            </div>

            <button type="submit" class="btn w-full bg-violet-600 py-3 text-white hover:bg-violet-500">
                <i data-lucide="plus" class="h-4 w-4"></i> إنشاء الشركة
            </button>
            <a href="{{ route('platform.companies.index') }}" class="btn w-full border border-white/10 text-slate-300 hover:bg-white/5">إلغاء</a>
        </div>
    </form>
@endsection