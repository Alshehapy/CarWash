<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>حجز موعد · {{ $company->name_ar }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100">
    @php
        $bookingConfig = [
            'classId' => (string) ($classes->first()?->id ?? ''),
            'prices' => $priceMatrix,
            'durations' => $services->mapWithKeys(fn ($service) => [$service->id => (int) $service->duration_minutes]),
        ];
    @endphp

    <script>
        window.bookingPortal = function (config) {
            return {
                classId: config.classId,
                prices: config.prices,
                durations: config.durations,
                selected: [],
                price(id) {
                    const row = this.prices[id] || {};
                    const value = row[this.classId];
                    return value === null || value === undefined ? null : Number(value);
                },
                toggle(id) {
                    if (this.price(id) === null) return;
                    if (this.selected.includes(id)) {
                        this.selected = this.selected.filter((item) => item !== id);
                    } else {
                        this.selected.push(id);
                    }
                },
                get total() {
                    return this.selected.reduce((sum, id) => sum + (this.price(id) || 0), 0);
                },
                get duration() {
                    return this.selected.reduce((sum, id) => sum + Number(this.durations[id] || 0), 0);
                },
            };
        };
    </script>

    <header class="bg-gradient-to-l from-brand-700 to-cyan-500 text-white">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4">
            <div class="flex items-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-white/15"><i data-lucide="sparkles" class="h-5 w-5"></i></span>
                <div>
                    <p class="text-lg font-bold">{{ $company->name_ar }}</p>
                    <p class="text-[11px] text-white/70">حجز موعد غسيل أونلاين</p>
                </div>
            </div>
            <a href="{{ route('company.login', ['company' => $company->slug]) }}" class="text-xs text-white/80 hover:text-white">دخول الموظفين</a>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-8" x-data='bookingPortal(@json($bookingConfig))'>
        @if (session('booking_success'))
            <div class="mb-4 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                <i data-lucide="check-circle-2" class="h-4 w-4"></i> {{ session('booking_success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('booking.store', ['company' => $company->slug]) }}" class="grid gap-6 lg:grid-cols-3">
            @csrf

            <div class="space-y-5 lg:col-span-2">
                <section class="card p-5">
                    <h2 class="mb-3 font-bold text-slate-800">1. اختر الفرع والمركبة</h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="label">الفرع</label>
                            <select name="branch_id" class="input" required>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">فئة السيارة</label>
                            <select name="vehicle_class_id" class="input" x-model="classId" required>
                                @foreach ($classes as $class)
                                    <option value="{{ $class->id }}">{{ $class->name_ar }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </section>

                <section class="card p-5">
                    <h2 class="mb-3 font-bold text-slate-800">2. اختر الخدمات</h2>
                    <div class="space-y-2">
                        @foreach ($services as $service)
                            <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-brand-300"
                                   :class="selected.includes({{ $service->id }}) ? 'border-brand-500 bg-brand-50/50' : ''">
                                <div class="flex items-center gap-3">
                                    <input type="checkbox" name="service_ids[]" value="{{ $service->id }}" class="h-4 w-4 rounded border-slate-300 text-brand-600"
                                           :disabled="price({{ $service->id }}) === null"
                                           @change="toggle({{ $service->id }})">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-700">{{ $service->name_ar }}</p>
                                        <p class="text-[11px] text-slate-400">{{ $service->category?->name_ar }} · {{ $service->duration_minutes }} دقيقة</p>
                                    </div>
                                </div>
                                <span class="text-sm font-bold text-brand-700">
                                    <template x-if="price({{ $service->id }}) !== null">
                                        <span x-text="price({{ $service->id }}).toFixed(2) + ' ر.س'"></span>
                                    </template>
                                    <template x-if="price({{ $service->id }}) === null">
                                        <span class="text-xs text-slate-300">غير متاحة</span>
                                    </template>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </section>

                <section class="card p-5">
                    <h2 class="mb-3 font-bold text-slate-800">3. بياناتك والموعد</h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="label">الاسم *</label>
                            <input type="text" name="customer_name" value="{{ old('customer_name') }}" class="input" required>
                        </div>
                        <div>
                            <label class="label">رقم الجوال *</label>
                            <input type="text" name="customer_phone" value="{{ old('customer_phone') }}" class="input" dir="ltr" required>
                        </div>
                        <div>
                            <label class="label">رقم اللوحة</label>
                            <input type="text" name="plate_number" value="{{ old('plate_number') }}" class="input">
                        </div>
                        <div>
                            <label class="label">الموعد *</label>
                            <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" class="input" required>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label">ملاحظات</label>
                            <textarea name="notes" rows="2" class="input">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </section>
            </div>

            <aside class="space-y-4 lg:sticky lg:top-6 lg:self-start">
                <div class="card p-5">
                    <h2 class="font-bold text-slate-800">ملخص الحجز</h2>
                    <div class="mt-3 space-y-2 text-sm">
                        <div class="flex justify-between"><span class="text-slate-400">الخدمات المختارة</span><span class="font-semibold" x-text="selected.length"></span></div>
                        <div class="flex justify-between"><span class="text-slate-400">المدة التقديرية</span><span class="font-semibold"><span x-text="duration"></span> دقيقة</span></div>
                        <div class="flex justify-between border-t border-slate-100 pt-2 text-base"><span class="text-slate-500">الإجمالي (قبل الضريبة)</span><span class="font-bold text-brand-700"><span x-text="total.toFixed(2)"></span> ر.س</span></div>
                        <p class="text-[11px] text-slate-400">تُضاف ضريبة القيمة المضافة عند إصدار الفاتورة في الفرع.</p>
                    </div>
                    <button type="submit" class="btn btn-primary mt-4 w-full py-3">
                        <i data-lucide="calendar-check" class="h-5 w-5"></i> تأكيد الحجز
                    </button>
                </div>

                <div class="card p-4 text-xs text-slate-500">
                    <p class="flex items-center gap-2"><i data-lucide="clock" class="h-4 w-4 text-brand-500"></i> سيتم تأكيد الموعد هاتفياً بعد استلام الطلب.</p>
                </div>
            </aside>
        </form>
    </main>
</body>
</html>