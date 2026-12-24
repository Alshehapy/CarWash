@extends('layouts.app')

@section('title', 'تذكرة دعم جديدة')

@section('content')
    <form method="POST" action="{{ route('company.support.store', ['company' => $currentCompany->slug]) }}" class="grid gap-4 lg:grid-cols-3">
        @csrf
        <div class="card space-y-4 p-5 lg:col-span-2">
            <div>
                <label class="label">الموضوع *</label>
                <input type="text" name="subject" value="{{ old('subject') }}" class="input" required>
            </div>
            <div>
                <label class="label">الأولوية *</label>
                <select name="priority" class="input">
                    <option value="low">منخفضة</option>
                    <option value="normal" selected>عادية</option>
                    <option value="high">عالية</option>
                </select>
            </div>
            <div>
                <label class="label">تفاصيل المشكلة *</label>
                <textarea name="message" rows="6" class="input" required>{{ old('message') }}</textarea>
            </div>
        </div>
        <div class="space-y-4">
            <button type="submit" class="btn btn-primary w-full py-3">إرسال التذكرة</button>
            <a href="{{ route('company.support.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost w-full">رجوع</a>
        </div>
    </form>
@endsection