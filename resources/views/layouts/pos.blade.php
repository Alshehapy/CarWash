<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'نقطة البيع') · {{ $currentCompany->name_ar ?? 'لمعة' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-100">
    @php
        $company = $currentCompany ?? request()->attributes->get('tenant_company');
        $posBranch = $branch ?? null;
        $posUser = auth()->user();
    @endphp

    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white shadow-sm">
        <div class="mx-auto flex max-w-[1700px] items-center justify-between gap-3 px-4 py-2.5">
            <div class="flex items-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow">
                    <i data-lucide="scan-barcode" class="h-5 w-5"></i>
                </span>
                <div class="leading-tight">
                    <p class="text-base font-bold text-slate-800">نقطة البيع <span class="text-brand-600">/ لمعة</span></p>
                    <p class="text-[11px] text-slate-400">{{ $company?->name_ar }} @if ($posBranch) · {{ $posBranch->name }} @endif</p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                @if ($posUser)
                    <span class="hidden items-center gap-2 rounded-xl bg-slate-50 px-3 py-1.5 text-xs text-slate-500 sm:flex">
                        <i data-lucide="user-round" class="h-4 w-4 text-brand-500"></i>
                        {{ $posUser->name }}
                    </span>
                @endif
                <a href="{{ route('company.dashboard', ['company' => $company?->slug]) }}" class="btn btn-ghost btn-sm">
                    <i data-lucide="layout-dashboard" class="h-4 w-4"></i> لوحة التحكم
                </a>
                <form method="POST" action="{{ route('company.logout', ['company' => $company?->slug]) }}">
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-sm text-rose-600 hover:bg-rose-50">
                        <i data-lucide="log-out" class="h-4 w-4"></i> خروج
                    </button>
                </form>
            </div>
        </div>
    </header>

    @if ($errors->any())
        <div class="mx-auto mt-3 max-w-[1700px] px-4">
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        </div>
    @endif

    <main class="mx-auto max-w-[1700px] px-4 py-4">
        @yield('content')
    </main>

    @livewireScripts
    @stack('scripts')
</body>
</html>