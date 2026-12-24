@extends('layouts.app')

@section('title', $employee->exists ? 'تعديل موظف' : 'موظف جديد')

@section('content')
    <form method="POST" action="{{ $employee->exists ? route('company.employees.update', ['company' => $currentCompany->slug, 'employee' => $employee]) : route('company.employees.store', ['company' => $currentCompany->slug]) }}" class="grid gap-4 lg:grid-cols-3">
        @csrf
        @if ($employee->exists) @method('PUT') @endif

        <div class="card p-5 lg:col-span-2">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">الاسم *</label>
                    <input type="text" name="name" value="{{ old('name', $employee->name) }}" class="input" required>
                </div>
                <div>
                    <label class="label">الجوال</label>
                    <input type="text" name="phone" value="{{ old('phone', $employee->phone) }}" class="input" dir="ltr">
                </div>
                <div>
                    <label class="label">المسمى الوظيفي</label>
                    <input type="text" name="job_title" value="{{ old('job_title', $employee->job_title) }}" class="input">
                </div>
                <div>
                    <label class="label">الفرع</label>
                    <select name="branch_id" class="input">
                        <option value="">بدون</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) old('branch_id', $employee->branch_id) === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">رقم الهوية / الإقامة</label>
                    <input type="text" name="national_id" value="{{ old('national_id', $employee->national_id) }}" class="input" dir="ltr">
                </div>
                <div>
                    <label class="label">حساب الدخول المرتبط (اختياري)</label>
                    <select name="user_id" class="input">
                        <option value="">بدون</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected((string) old('user_id', $employee->user_id) === (string) $user->id)>{{ $user->name }} ({{ $user->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">تاريخ التعيين</label>
                    <input type="date" name="hire_date" value="{{ old('hire_date', optional($employee->hire_date)->toDateString()) }}" class="input">
                </div>
                <div>
                    <label class="label">انتهاء الإقامة</label>
                    <input type="date" name="iqama_expiry" value="{{ old('iqama_expiry', optional($employee->iqama_expiry)->toDateString()) }}" class="input">
                </div>
                <div>
                    <label class="label">نظام الراتب *</label>
                    <select name="salary_type" class="input">
                        @foreach (['monthly' => 'شهري', 'weekly' => 'أسبوعي', 'daily' => 'يومي', 'hourly' => 'بالساعة'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('salary_type', $employee->salary_type) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">الراتب الأساسي *</label>
                    <input type="number" step="0.01" min="0" name="salary_amount" value="{{ old('salary_amount', $employee->salary_amount) }}" class="input" required>
                </div>
                <label class="flex items-center gap-2 self-end text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $employee->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-brand-600"> على رأس العمل</label>
            </div>
        </div>

        <div class="space-y-4">
            <button type="submit" class="btn btn-primary w-full py-3">حفظ الموظف</button>
            <a href="{{ route('company.employees.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost w-full">رجوع</a>
        </div>
    </form>
@endsection