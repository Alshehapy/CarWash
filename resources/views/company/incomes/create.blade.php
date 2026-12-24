@extends('layouts.app')

@section('title', 'إيراد جديد')

@section('content')
    <form method="POST" action="{{ route('company.incomes.store', ['company' => $currentCompany->slug]) }}" class="grid gap-4 lg:grid-cols-3">
        @csrf
        <div class="card space-y-4 p-5 lg:col-span-2">
            <div class="grid gap-4 sm:grid-cols-2">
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
                    <input type="date" name="income_date" value="{{ old('income_date', now()->toDateString()) }}" class="input" required>
                </div>
                <div>
                    <label class="label">التصنيف</label>
                    <input type="text" name="category" value="{{ old('category') }}" class="input" placeholder="عقود شركات، تأجير ركن...">
                </div>
                <div>
                    <label class="label">المبلغ *</label>
                    <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" class="input" required>
                </div>
                <div class="sm:col-span-2">
                    <label class="label">البيان *</label>
                    <textarea name="description" rows="3" class="input" required>{{ old('description') }}</textarea>
                </div>
            </div>
        </div>
        <div class="space-y-4">
            <button type="submit" class="btn btn-primary w-full py-3">حفظ الإيراد</button>
            <a href="{{ route('company.incomes.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost w-full">رجوع</a>
        </div>
    </form>
@endsection