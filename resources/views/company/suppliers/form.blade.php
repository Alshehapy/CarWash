@extends('layouts.app')

@section('title', $supplier->exists ? 'تعديل مورد' : 'مورد جديد')

@section('content')
    <form method="POST" action="{{ $supplier->exists ? route('company.suppliers.update', ['company' => $currentCompany->slug, 'supplier' => $supplier]) : route('company.suppliers.store', ['company' => $currentCompany->slug]) }}" class="grid gap-4 lg:grid-cols-3">
        @csrf
        @if ($supplier->exists) @method('PUT') @endif

        <div class="card p-5 lg:col-span-2">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label">اسم المورد *</label>
                    <input type="text" name="name" value="{{ old('name', $supplier->name) }}" class="input" required>
                </div>
                <div>
                    <label class="label">الهاتف</label>
                    <input type="text" name="phone" value="{{ old('phone', $supplier->phone) }}" class="input" dir="ltr">
                </div>
                <div>
                    <label class="label">البريد الإلكتروني</label>
                    <input type="email" name="email" value="{{ old('email', $supplier->email) }}" class="input" dir="ltr">
                </div>
                <div>
                    <label class="label">الرقم الضريبي</label>
                    <input type="text" name="vat_number" value="{{ old('vat_number', $supplier->vat_number) }}" class="input" dir="ltr">
                </div>
                <div class="sm:col-span-2">
                    <label class="label">العنوان</label>
                    <textarea name="address" rows="2" class="input">{{ old('address', $supplier->address) }}</textarea>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <button type="submit" class="btn btn-primary w-full py-3">حفظ المورد</button>
            <a href="{{ route('company.suppliers.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost w-full">رجوع</a>
        </div>
    </form>
@endsection