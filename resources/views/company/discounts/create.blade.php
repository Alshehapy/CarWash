@extends('layouts.app')

@section('title', 'كوبون خصم جديد')

@section('content')
    <form method="POST" action="{{ route('company.discounts.store', ['company' => $currentCompany->slug]) }}" class="grid gap-4 lg:grid-cols-3">
        @csrf
        <div class="card space-y-4 p-5 lg:col-span-2">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">الكود *</label>
                    <input type="text" name="code" value="{{ old('code') }}" class="input" dir="ltr" placeholder="WELCOME10" required>
                </div>
                <div>
                    <label class="label">النوع *</label>
                    <select name="type" class="input">
                        <option value="percent">نسبة %</option>
                        <option value="fixed">مبلغ ثابت</option>
                    </select>
                </div>
                <div>
                    <label class="label">القيمة *</label>
                    <input type="number" step="0.01" min="0.01" name="value" value="{{ old('value') }}" class="input" required>
                </div>
                <div>
                    <label class="label">الحد الأدنى للطلب</label>
                    <input type="number" step="0.01" min="0" name="min_order" value="{{ old('min_order', 0) }}" class="input">
                </div>
                <div>
                    <label class="label">أقصى عدد استخدام</label>
                    <input type="number" min="1" name="max_uses" value="{{ old('max_uses') }}" class="input" placeholder="غير محدود">
                </div>
                <div>
                    <label class="label">تاريخ البدء</label>
                    <input type="date" name="starts_at" value="{{ old('starts_at') }}" class="input">
                </div>
                <div>
                    <label class="label">تاريخ الانتهاء</label>
                    <input type="date" name="expires_at" value="{{ old('expires_at') }}" class="input">
                </div>
                <label class="flex items-end gap-2 text-sm"><input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-slate-300 text-brand-600"> نشط</label>
            </div>
        </div>
        <div class="space-y-4">
            <button type="submit" class="btn btn-primary w-full py-3">حفظ الكوبون</button>
            <a href="{{ route('company.discounts.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost w-full">رجوع</a>
        </div>
    </form>
@endsection