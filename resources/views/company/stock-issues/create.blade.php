@extends('layouts.app')

@section('title', 'سند صرف مواد')

@section('content')
    <form method="POST" action="{{ route('company.stock-issues.store', ['company' => $currentCompany->slug]) }}" class="grid gap-4 lg:grid-cols-3">
        @csrf
        <div class="card space-y-4 p-5 lg:col-span-2">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">الفرع *</label>
                    <select name="branch_id" class="input" required>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) old('branch_id', auth()->user()->default_branch_id) === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">الصنف *</label>
                    <select name="item_id" class="input" required>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" @selected(old('item_id') == $item->id)>{{ $item->name_ar }} ({{ $item->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">الكمية *</label>
                    <input type="number" step="0.001" min="0.001" name="quantity" value="{{ old('quantity') }}" class="input" required>
                </div>
                <div>
                    <label class="label">نوع الصرف *</label>
                    <select name="issue_type" class="input">
                        <option value="operational" @selected(old('issue_type') === 'operational')>تشغيلي</option>
                        <option value="waste" @selected(old('issue_type') === 'waste')>هالك / تالف</option>
                    </select>
                </div>
                <div>
                    <label class="label">الموظف المستلم</label>
                    <select name="receiver_employee_id" class="input">
                        <option value="">بدون</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected(old('receiver_employee_id') == $employee->id)>{{ $employee->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">الكمية القديمة المسلّمة (قديم بجديد)</label>
                    <input type="number" step="0.001" min="0" name="returned_old_qty" value="{{ old('returned_old_qty') }}" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="label">سبب الصرف (إلزامي للهالك)</label>
                    <textarea name="reason" rows="3" class="input">{{ old('reason') }}</textarea>
                </div>
            </div>
        </div>
        <div class="space-y-4">
            <button type="submit" class="btn btn-primary w-full py-3">تسجيل الصرف</button>
            <a href="{{ route('company.stock-issues.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost w-full">رجوع</a>
        </div>
    </form>
@endsection