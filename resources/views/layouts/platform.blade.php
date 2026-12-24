<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'لوحة المنصة') · لمعة</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('head')
</head>
<body class="min-h-screen bg-slate-950 text-slate-100" x-data="{ mobileNav: false }">
    @php $platformUser = auth('platform')->user(); @endphp

    <div class="flex min-h-screen">
        <aside class="sticky top-0 hidden h-screen w-64 shrink-0 flex-col border-l border-white/10 bg-slate-900 lg:flex">
            <div class="flex items-center gap-3 border-b border-white/10 px-5 py-4">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white shadow-lg">
                    <i data-lucide="shield-check" class="h-5 w-5"></i>
                </span>
                <div class="leading-tight">
                    <p class="text-lg font-bold">لوحة المنصة</p>
                    <p class="text-[11px] text-slate-400">Lamaa Platform</p>
                </div>
            </div>

            <nav class="flex-1 space-y-1 px-3 py-4">
                <a href="{{ route('platform.dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium {{ request()->routeIs('platform.dashboard') ? 'bg-violet-600 text-white' : 'text-slate-300 hover:bg-white/5' }}">
                    <i data-lucide="gauge" class="h-5 w-5"></i> نظرة عامة
                </a>
                <a href="{{ route('platform.companies.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium {{ request()->routeIs('platform.companies.*') ? 'bg-violet-600 text-white' : 'text-slate-300 hover:bg-white/5' }}">
                    <i data-lucide="building-2" class="h-5 w-5"></i> الشركات والاشتراكات
                </a>
                <a href="{{ route('platform.support.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium {{ request()->routeIs('platform.support.*') ? 'bg-violet-600 text-white' : 'text-slate-300 hover:bg-white/5' }}">
                    <i data-lucide="life-buoy" class="h-5 w-5"></i> الدعم الفني
                </a>
            </nav>

            <div class="border-t border-white/10 p-4">
                <div class="mb-3 flex items-center gap-2">
                    <span class="grid h-9 w-9 place-items-center rounded-full bg-violet-500/20 text-sm font-bold text-violet-300">{{ mb_substr($platformUser?->name ?? 'م', 0, 1) }}</span>
                    <div class="min-w-0 leading-tight">
                        <p class="truncate text-sm font-semibold">{{ $platformUser?->name }}</p>
                        <p class="truncate text-[11px] text-slate-400">{{ $platformUser?->is_super ? 'مالك المنصة' : 'دعم فني' }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('platform.logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm text-slate-400 hover:bg-white/5 hover:text-rose-400">
                        <i data-lucide="log-out" class="h-4 w-4"></i> تسجيل الخروج
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col bg-slate-950">
            <header class="sticky top-0 z-30 flex items-center gap-3 border-b border-white/10 bg-slate-950/80 px-4 py-3 backdrop-blur lg:px-6">
                <button type="button" class="grid h-9 w-9 place-items-center rounded-lg border border-white/10 lg:hidden" @click="mobileNav = true">
                    <i data-lucide="menu" class="h-5 w-5"></i>
                </button>
                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-lg font-bold">@yield('title', 'لوحة المنصة')</h1>
                    @hasSection('subtitle')
                        <p class="truncate text-xs text-slate-400">@yield('subtitle')</p>
                    @endif
                </div>
                <span class="badge bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/30">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span> النظام يعمل
                </span>
            </header>

            @if (session('status'))
                <div class="mx-4 mt-4 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300 lg:mx-6">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mx-4 mt-4 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-300 lg:mx-6">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <main class="flex-1 px-4 py-5 lg:px-6">
                @yield('content')
            </main>
        </div>
    </div>

    @livewireScripts
    @stack('scripts')
</body>
</html>