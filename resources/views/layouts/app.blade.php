<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'لوحة التحكم') · {{ $currentCompany->name_ar ?? 'لمعة' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('head')
</head>
<body class="min-h-screen bg-slate-100" x-data="{ mobileNav: false }">
    @php
        $company = $currentCompany ?? request()->attributes->get('tenant_company');
        $c = $company?->slug;
        $user = auth()->user();
        $nav = [
            ['route' => 'company.dashboard', 'label' => 'لوحة التحكم', 'icon' => 'layout-dashboard', 'can' => null],
            ['route' => 'company.pos', 'label' => 'نقطة البيع', 'icon' => 'scan-barcode', 'can' => 'pos.operate'],
            ['route' => 'company.invoices.index', 'label' => 'الفواتير', 'icon' => 'receipt-text', 'can' => 'invoices.view'],
            ['route' => 'company.customers.index', 'label' => 'العملاء', 'icon' => 'users', 'can' => 'customers.view'],
            ['route' => 'company.catalog.index', 'label' => 'الكتالوج والخدمات', 'icon' => 'sparkles', 'can' => 'services.view'],
            ['route' => 'company.inventory.index', 'label' => 'المخزون', 'icon' => 'package', 'can' => 'inventory.view'],
            ['route' => 'company.purchases.index', 'label' => 'المشتريات', 'icon' => 'truck', 'can' => 'purchases.view'],
            ['route' => 'company.subscriptions.index', 'label' => 'الاشتراكات', 'icon' => 'ticket', 'can' => 'subscriptions.view'],
            ['route' => 'company.bookings.index', 'label' => 'الحجوزات', 'icon' => 'calendar-clock', 'can' => 'bookings.view'],
            ['route' => 'company.expenses.index', 'label' => 'المصروفات', 'icon' => 'receipt', 'can' => 'expenses.view'],
            ['route' => 'company.employees.index', 'label' => 'الموظفون', 'icon' => 'contact', 'can' => 'employees.view'],
            ['route' => 'company.payroll.index', 'label' => 'الرواتب', 'icon' => 'hand-coins', 'can' => 'payroll.view'],
            ['route' => 'company.shifts.index', 'label' => 'الورديات', 'icon' => 'clock', 'can' => 'shifts.view'],
            ['route' => 'company.users.index', 'label' => 'المستخدمون', 'icon' => 'shield', 'can' => 'users.view'],
            ['route' => 'company.reports.index', 'label' => 'التقارير', 'icon' => 'bar-chart-3', 'can' => 'reports.view'],
            ['route' => 'company.accounting.index', 'label' => 'الفترات المحاسبية', 'icon' => 'calendar-lock', 'can' => 'accounting.view'],
            ['route' => 'company.audit.index', 'label' => 'سجل النشاط', 'icon' => 'history', 'can' => 'audit.view'],
            ['route' => 'company.support.index', 'label' => 'الدعم الفني', 'icon' => 'life-buoy', 'can' => 'support.view'],
            ['route' => 'company.settings.edit', 'label' => 'الإعدادات', 'icon' => 'settings', 'can' => 'settings.view'],
        ];
    @endphp

    @if (session('impersonator_id'))
        <div class="flex items-center justify-center gap-3 bg-rose-600 px-4 py-1.5 text-center text-xs font-semibold text-white no-print">
            <i data-lucide="shield-alert" class="h-4 w-4"></i>
            <span>أنت تتصفح حالياً بصفتك: {{ $company?->name_ar }} — وضع الدخول بالنيابة من لوحة المنصة.</span>
            <form method="POST" action="{{ route('platform.stop-impersonate') }}">
                @csrf
                <button type="submit" class="rounded-lg bg-white/20 px-2 py-0.5 hover:bg-white/30">إنهاء</button>
            </form>
        </div>
    @endif

    <div class="flex min-h-screen">
        <aside class="sticky top-0 hidden h-screen w-64 shrink-0 flex-col border-l border-slate-200 bg-white lg:flex">
            <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow">
                    <i data-lucide="sparkles" class="h-5 w-5"></i>
                </span>
                <div class="leading-tight">
                    <p class="text-lg font-bold text-slate-800">لمعة</p>
                    <p class="text-[11px] text-slate-400">Lamaa Car Wash</p>
                </div>
            </div>

            <div class="mx-3 mt-3 rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-500">
                <p class="font-semibold text-slate-700">{{ $company?->name_ar }}</p>
                <p class="mt-0.5">{{ $user?->default_branch_id ? \App\Models\Branch::find($user->default_branch_id)?->name : 'كافة الفروع' }}</p>
            </div>

            @include('layouts.partials.sidebar-nav', ['nav' => $nav, 'c' => $c])

            <div class="border-t border-slate-100 p-3">
                <div class="flex items-center gap-3 rounded-xl px-2 py-2">
                    <span class="grid h-9 w-9 place-items-center rounded-full bg-brand-100 text-sm font-bold text-brand-700">
                        {{ mb_substr($user?->name ?? 'م', 0, 1) }}
                    </span>
                    <div class="min-w-0 flex-1 leading-tight">
                        <p class="truncate text-sm font-semibold text-slate-700">{{ $user?->name }}</p>
                        <p class="truncate text-[11px] text-slate-400">{{ $user?->job_title ?? $user?->email }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('company.logout', ['company' => $c]) }}">
                    @csrf
                    <button type="submit" class="mt-1 flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-slate-500 hover:bg-rose-50 hover:text-rose-600">
                        <i data-lucide="log-out" class="h-4 w-4"></i>
                        تسجيل الخروج
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex items-center gap-3 border-b border-slate-200 bg-white/80 px-4 py-3 backdrop-blur lg:px-6">
                <button type="button" class="grid h-9 w-9 place-items-center rounded-lg border border-slate-200 text-slate-600 lg:hidden" @click="mobileNav = true">
                    <i data-lucide="menu" class="h-5 w-5"></i>
                </button>

                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-lg font-bold text-slate-800">@yield('title', 'لوحة التحكم')</h1>
                    @hasSection('subtitle')
                        <p class="truncate text-xs text-slate-400">@yield('subtitle')</p>
                    @endif
                </div>

                @php
                    $unreadCount = auth()->user()->unreadNotifications()->count();
                    $recentNotifications = auth()->user()->notifications()->latest()->limit(6)->get();
                @endphp
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" class="relative grid h-9 w-9 place-items-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50">
                        <i data-lucide="bell" class="h-5 w-5"></i>
                        @if ($unreadCount > 0)
                            <span class="absolute -left-1 -top-1 grid h-5 min-w-[1.25rem] place-items-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white">{{ $unreadCount }}</span>
                        @endif
                    </button>
                    <div x-show="open" x-cloak @click.outside="open = false" class="absolute end-0 z-40 mt-2 w-80 rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
                        <div class="flex items-center justify-between px-2 py-1">
                            <span class="text-sm font-bold text-slate-700">الإشعارات</span>
                            <a href="{{ route('company.notifications.index', ['company' => $c]) }}" class="text-xs text-brand-600 hover:underline">عرض الكل</a>
                        </div>
                        <div class="max-h-80 overflow-y-auto">
                            @forelse ($recentNotifications as $notification)
                                <a href="{{ route('company.notifications.read', ['company' => $c, 'notification' => $notification->id]) }}" class="flex items-start gap-2 rounded-xl px-2 py-2 hover:bg-slate-50">
                                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-slate-100 text-slate-500"><i data-lucide="{{ $notification->data['icon'] ?? 'bell' }}" class="h-4 w-4"></i></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-xs font-semibold text-slate-700">{{ $notification->data['title'] ?? 'تنبيه' }}</span>
                                        <span class="block truncate text-[11px] text-slate-400">{{ $notification->data['body'] ?? '' }}</span>
                                    </span>
                                    @unless ($notification->read_at)
                                        <span class="mt-1 h-1.5 w-1.5 rounded-full bg-brand-500"></span>
                                    @endunless
                                </a>
                            @empty
                                <p class="px-2 py-6 text-center text-xs text-slate-400">لا توجد إشعارات</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <a href="{{ route('company.pos', ['company' => $c]) }}" class="btn btn-primary btn-sm hidden sm:inline-flex">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    فاتورة جديدة
                </a>
            </header>

            @if (session('status'))
                <div class="mx-4 mt-4 flex items-start gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 lg:mx-6">
                    <i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0"></i>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="mx-4 mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 lg:mx-6">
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

    <div class="fixed inset-0 z-40 lg:hidden" x-show="mobileNav" x-cloak>
        <div class="absolute inset-0 bg-slate-900/40" @click="mobileNav = false"></div>
        <aside class="absolute inset-y-0 right-0 flex w-72 flex-col bg-white shadow-xl" x-show="mobileNav" x-transition>
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-4">
                <div class="flex items-center gap-2">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white">
                        <i data-lucide="sparkles" class="h-4 w-4"></i>
                    </span>
                    <span class="font-bold text-slate-800">لمعة</span>
                </div>
                <button type="button" class="text-slate-400" @click="mobileNav = false">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
            @include('layouts.partials.sidebar-nav', ['nav' => $nav, 'c' => $c])
        </aside>
    </div>

    @livewireScripts
    @stack('scripts')
</body>
</html>