@extends('layouts.app')

@section('title', 'سلفة جديدة')

@section('content')
    <form method="POST" action="{{ route('company.advances.store', ['company' => $currentCompany->slug]) }}" class="grid gap-4 lg:grid-cols-3">
        @csrf
        <div class="card space-y-4 p-5 lg:col-span-2">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label">الموظف *</label>
                    <select name="employee_id" class="input" required>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected(old('employee_id') == $employee->id)>{{ $employee->name }} — {{ $employee->job_title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">مبلغ السلفة *</label>
                    <input type="number" step="0.01" min="1" name="amount" value="{{ old('amount') }}" class="input" required>
                </div>
                <div>
                    <label class="label">عدد الأقساط *</label>
                    <input type="number" min="1" max="24" name="installments_count" value="{{ old('installments_count', 1) }}" class="input" required>
                </div>
                <div>
                    <label class="label">أول شهر استقطاع *</label>
                    <input type="month" name="first_due_month" value="{{ old('first_due_month', now()->format('Y-m')) }}" class="input" required>
                </div>
                <div class="sm:col-span-2">
                    <label class="label">ملاحظات</label>
                    <textarea name="notes" rows="2" class="input">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>
        <div class="space-y-4">
            <button type="submit" class="btn btn-primary w-full py-3">تسجيل السلفة وتوليد الأقساط</button>
            <a href="{{ route('company.advances.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost w-full">رجوع</a>
        </div>
    </form>
@endsection