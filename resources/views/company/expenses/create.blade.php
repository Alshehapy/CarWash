@extends('layouts.app')

@section('title', 'مصروف جديد')

@section('content')
    <form method="POST" action="{{ route('company.expenses.store', ['company' => $currentCompany->slug]) }}" class="grid gap-4 lg:grid-cols-3">
        @csrf
        <div class="card space-y-4 p-5 lg:col-span-2">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">التصنيف</label>
                    <select name="category_id" class="input">
                        <option value="">بدون</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">الفرع</label>
                    <select name="branch_id" class="input">
                        <option value="">عام</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">التاريخ *</label>
                    <input type="date" name="expense_date" value="{{ old('expense_date', now()->toDateString()) }}" class="input" required>
                </div>
                <div>
                    <label class="label">رقم المستند الخارجي</label>
                    <input type="text" name="reference_no" value="{{ old('reference_no') }}" class="input">
                </div>
                <div>
                    <label class="label">المبلغ *</label>
                    <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" class="input" required>
                </div>
                <div>
                    <label class="label">المدفوع فعلاً</label>
                    <input type="number" step="0.01" min="0" name="paid_amount" value="{{ old('paid_amount') }}" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="label">البيان *</label>
                    <textarea name="description" rows="3" class="input" required>{{ old('description') }}</textarea>
                </div>
                <div class="flex items-center gap-4 sm:col-span-2">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_recurring" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600"> مصروف دوري</label>
                    <select name="recurrence" class="input w-40">
                        <option value="">الدورية</option>
                        <option value="days">أيام</option>
                        <option value="monthly">شهري</option>
                        <option value="yearly">سنوي</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="space-y-4">
            <button type="submit" class="btn btn-primary w-full py-3">حفظ المصروف</button>
            <a href="{{ route('company.expenses.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost w-full">رجوع</a>
        </div>
    </form>
@endsection