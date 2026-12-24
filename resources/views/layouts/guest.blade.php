<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'تسجيل الدخول') · لمعة</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-slate-100">
    <div class="grid min-h-screen lg:grid-cols-2">
        <section class="relative hidden overflow-hidden bg-gradient-to-br from-brand-700 via-brand-600 to-cyan-500 lg:flex lg:flex-col lg:justify-between p-10 text-white">
            <div class="absolute -left-24 -top-24 h-72 w-72 rounded-full bg-white/10"></div>
            <div class="absolute -bottom-20 -right-16 h-80 w-80 rounded-full bg-white/10"></div>

            <div class="relative flex items-center gap-3">
                <span class="grid h-11 w-11 place-items-center rounded-2xl bg-white/15 backdrop-blur">
                    <i data-lucide="sparkles" class="h-6 w-6"></i>
                </span>
                <div>
                    <p class="text-2xl font-bold">لمعة</p>
                    <p class="text-xs text-white/70">منصة إدارة مغاسل ومراكز العناية بالسيارات</p>
                </div>
            </div>

            <div class="relative space-y-5">
                <h2 class="text-3xl font-bold leading-snug">نظام متكامل لإدارة مغسلتك<br>من الكاشير إلى التقارير المالية</h2>
                <ul class="space-y-3 text-sm text-white/85">
                    <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4"></i> كاشير سريع مع فوترة إلكترونية متوافقة مع ZATCA</li>
                    <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4"></i> مخزون منضبط بالجرد الدوري والصرف اليدوي</li>
                    <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4"></i> اشتراكات بالزيارات، ولاء، ومحفظة رقمية</li>
                    <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4"></i> رواتب وعمولات وسلف تُحسب آلياً</li>
                </ul>
            </div>

            <p class="relative text-xs text-white/60">© {{ date('Y') }} لمعة — جميع الحقوق محفوظة</p>
        </section>

        <section class="flex items-center justify-center px-4 py-10">
            <div class="w-full max-w-md">
                <div class="mb-6 flex items-center gap-2 lg:hidden">
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-600 text-white">
                        <i data-lucide="sparkles" class="h-5 w-5"></i>
                    </span>
                    <span class="text-xl font-bold text-slate-800">لمعة</span>
                </div>
                @yield('content')
            </div>
        </section>
    </div>
    @stack('scripts')
</body>
</html>