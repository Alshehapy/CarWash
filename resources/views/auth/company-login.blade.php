@extends('layouts.guest')

@section('title', 'تسجيل الدخول')

@section('content')
    <div class="card p-7">
        <div class="mb-6 flex items-center gap-3">
            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-brand-50 text-brand-700">
                <i data-lucide="building-2" class="h-6 w-6"></i>
            </span>
            <div>
                <p class="text-xs text-slate-400">بوابة الشركة</p>
                <h1 class="text-xl font-bold text-slate-800">{{ $company->name_ar }}</h1>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('company.login.attempt', ['company' => $company->slug]) }}" class="space-y-4">
            @csrf
            <div>
                <label class="label" for="email">البريد الإلكتروني</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                       class="input" placeholder="name@company.sa">
            </div>
            <div>
                <label class="label" for="password">كلمة المرور</label>
                <input id="password" name="password" type="password" required class="input" placeholder="••••••••">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-500">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-300">
                تذكرني على هذا الجهاز
            </label>
            <button type="submit" class="btn btn-primary w-full">
                <i data-lucide="log-in" class="h-4 w-4"></i> تسجيل الدخول
            </button>
        </form>

        @php $demo = config('lamaa.demo_accounts')[$company->slug] ?? null; @endphp
        @if ($demo)
            <div class="mt-5 rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-500">
                <p class="font-semibold text-slate-600">حساب تجريبي لـ {{ $company->name_ar }}</p>
                <ul class="mt-1 space-y-0.5">
                    @foreach ($demo['accounts'] as $email => $role)
                        <li>{{ $role }}: <span dir="ltr" class="font-mono">{{ $email }}</span></li>
                    @endforeach
                </ul>
                <p class="mt-1">كلمة المرور للجميع: <span dir="ltr" class="font-mono">{{ $demo['password'] }}</span></p>
            </div>
        @else
            <div class="mt-5 rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-500">
                استخدم بيانات الدخول التي زوّدتك بها إدارة شركتك.
            </div>
        @endif

        <div class="mt-4 flex items-center justify-between text-xs text-slate-400">
            <a href="{{ route('booking.portal', ['company' => $company->slug]) }}" class="hover:text-brand-600">حجز موعد كعميل</a>
            <a href="{{ route('landing') }}" class="hover:text-brand-600">العودة للرئيسية</a>
        </div>
    </div>
@endsection