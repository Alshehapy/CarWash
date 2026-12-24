@extends('layouts.guest')

@section('title', 'دخول لوحة المنصة')

@section('content')
    <div class="card overflow-hidden p-0">
        <div class="flex items-center gap-3 bg-gradient-to-l from-violet-600 to-fuchsia-600 px-7 py-5 text-white">
            <span class="grid h-11 w-11 place-items-center rounded-2xl bg-white/15">
                <i data-lucide="shield-check" class="h-6 w-6"></i>
            </span>
            <div>
                <p class="text-xs text-white/70">لوحة المنصة المركزية</p>
                <h1 class="text-xl font-bold">دخول مالك المنصة</h1>
            </div>
        </div>

        <div class="p-7">
            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('platform.login.attempt') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="label" for="email">البريد الإلكتروني</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="input" placeholder="admin@lamaa.sa">
                </div>
                <div>
                    <label class="label" for="password">كلمة المرور</label>
                    <input id="password" name="password" type="password" required class="input" placeholder="••••••••">
                </div>
                <button type="submit" class="btn w-full bg-slate-900 text-white hover:bg-slate-800">
                    <i data-lucide="log-in" class="h-4 w-4"></i> دخول المنصة
                </button>
            </form>

            <div class="mt-5 rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-500">
                <p class="font-semibold text-slate-600">حساب تجريبي</p>
                <p class="mt-1"><span dir="ltr" class="font-mono">admin@lamaa.sa</span> / <span dir="ltr" class="font-mono">password</span></p>
            </div>

            <div class="mt-4 text-xs text-slate-400">
                <a href="{{ route('landing') }}" class="hover:text-brand-600">العودة للرئيسية</a>
            </div>
        </div>
    </div>
@endsection