<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>لمعة · منصة إدارة مغاسل السيارات</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white text-slate-800">
    <header class="sticky top-0 z-30 border-b border-slate-100 bg-white/80 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3.5">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow">
                    <i data-lucide="sparkles" class="h-5 w-5"></i>
                </span>
                <div class="leading-tight">
                    <p class="text-lg font-bold">لمعة</p>
                    <p class="text-[11px] text-slate-400">Lamaa Car Wash SaaS</p>
                </div>
            </a>
            <nav class="flex items-center gap-2">
                <a href="{{ route('platform.login') }}" class="btn btn-ghost btn-sm">
                    <i data-lucide="shield-check" class="h-4 w-4"></i> دخول المنصة
                </a>
                @if ($companies->isNotEmpty())
                    <a href="{{ route('booking.portal', ['company' => $companies->first()->slug]) }}" class="btn btn-primary btn-sm">
                        <i data-lucide="calendar-check" class="h-4 w-4"></i> احجز موعداً
                    </a>
                @endif
            </nav>
        </div>
    </header>

    <section class="relative overflow-hidden bg-gradient-to-br from-brand-700 via-brand-600 to-cyan-500 text-white">
        <div class="absolute -left-24 -top-24 h-72 w-72 rounded-full bg-white/10"></div>
        <div class="absolute -bottom-32 -right-20 h-96 w-96 rounded-full bg-white/10"></div>
        <div class="relative mx-auto grid max-w-6xl gap-10 px-4 py-16 lg:grid-cols-2 lg:items-center lg:py-24">
            <div class="space-y-6">
                <span class="badge bg-white/15 text-white ring-1 ring-white/30">
                    <i data-lucide="sparkles" class="h-3.5 w-3.5"></i> منصة سحابية متعددة الشركات والفروع
                </span>
                <h1 class="text-4xl font-bold leading-tight lg:text-5xl">
                    أدر مغسلتك بلمعة<br><span class="text-cyan-100">من أول فاتورة… إلى آخر تقرير</span>
                </h1>
                <p class="max-w-xl text-white/80">
                    كاشير سريع، فوترة إلكترونية متوافقة مع هيئة الزكاة والضريبة، مخزون منضبط بالجرد الدوري،
                    اشتراكات بالزيارات، ورواتب وعمولات تُحسب آلياً — كل ذلك في نظام واحد.
                </p>
                <div class="flex flex-wrap gap-3">
                    @if ($companies->isNotEmpty())
                        <a href="{{ route('company.login', ['company' => $companies->first()->slug]) }}" class="btn bg-white text-brand-700 hover:bg-cyan-50">
                            <i data-lucide="log-in" class="h-4 w-4"></i> دخول لوحة الشركة
                        </a>
                        <a href="{{ route('booking.portal', ['company' => $companies->first()->slug]) }}" class="btn border border-white/40 text-white hover:bg-white/10">
                            تجربة بوابة الحجز
                        </a>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4 text-slate-800">
                @foreach ([
                    ['icon' => 'scan-barcode', 'title' => 'كاشير فائق السرعة', 'desc' => 'إصدار الفاتورة في ثوانٍ مع QR متوافق'],
                    ['icon' => 'package', 'title' => 'مخزون منضبط', 'desc' => 'جرد دوري وصرف يدوي ومتوسط تكلفة مرجح'],
                    ['icon' => 'ticket', 'title' => 'اشتراكات بالزيارات', 'desc' => 'بيع الاشتراكات واستهلاك الزيارات آلياً'],
                    ['icon' => 'wallet', 'title' => 'محفظة وولاء', 'desc' => 'رصيد مسبق الدفع ونقاط ولاء للعملاء'],
                ] as $feature)
                    <div class="rounded-2xl bg-white/95 p-5 shadow-lg">
                        <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-50 text-brand-700">
                            <i data-lucide="{{ $feature['icon'] }}" class="h-5 w-5"></i>
                        </span>
                        <p class="mt-3 font-bold">{{ $feature['title'] }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $feature['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-14">
        <div class="mb-6 flex items-end justify-between">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">الشركات على المنصة</h2>
                <p class="mt-1 text-sm text-slate-500">اختر شركة للدخول إلى لوحتها أو حجز موعد عبر بوابتها العامة.</p>
            </div>
        </div>

        @if ($companies->isEmpty())
            <x-empty title="لا توجد شركات بعد" description="ابدأ بإنشاء شركة من لوحة المنصة." icon="building-2" />
        @else
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($companies as $company)
                    <div class="card p-5">
                        <div class="flex items-start justify-between">
                            <div class="flex items-center gap-3">
                                <span class="grid h-11 w-11 place-items-center rounded-xl bg-brand-50 text-brand-700">
                                    <i data-lucide="building-2" class="h-5 w-5"></i>
                                </span>
                                <div>
                                    <p class="font-bold text-slate-800">{{ $company->name_ar }}</p>
                                    <p class="text-xs text-slate-400">{{ $company->city ?? 'السعودية' }} · {{ $company->slug }}</p>
                                </div>
                            </div>
                            <x-status-badge :status="$company->status" />
                        </div>
                        <div class="mt-4 flex gap-2">
                            <a href="{{ route('company.login', ['company' => $company->slug]) }}" class="btn btn-primary btn-sm flex-1">لوحة الشركة</a>
                            <a href="{{ route('booking.portal', ['company' => $company->slug]) }}" class="btn btn-ghost btn-sm flex-1">حجز موعد</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <footer class="border-t border-slate-100 bg-slate-50">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-4 py-6 text-xs text-slate-400 sm:flex-row">
            <p>© {{ date('Y') }} لمعة — منصة إدارة مغاسل ومراكز العناية بالسيارات.</p>
            <a href="{{ route('platform.login') }}" class="hover:text-brand-600">دخول مالك المنصة</a>
        </div>
    </footer>
</body>
</html>