<div class="space-y-4">
    {{-- Tabs & shift --}}
    <div class="card flex flex-wrap items-center justify-between gap-3 p-3">
        <div class="flex flex-wrap items-center gap-2">
            <span class="badge bg-brand-600 text-white">
                <i data-lucide="receipt" class="h-3.5 w-3.5"></i> فاتورة جديدة
            </span>
            @foreach ($parked as $index => $item)
                <button type="button" wire:click="resume({{ $index }})" class="badge border border-slate-200 bg-white text-slate-600 hover:border-brand-300">
                    <i data-lucide="pause-circle" class="h-3.5 w-3.5"></i> {{ $item['label'] }} ({{ count($item['cart']) }})
                </button>
            @endforeach
        </div>

        <div class="flex items-center gap-2">
            @if ($shift)
                <div class="flex items-center gap-1">
                    <span class="badge bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> وردية مفتوحة
                    </span>
                    <div x-data="{ open: false }" class="relative">
                        <button type="button" @click="open = !open" class="btn btn-ghost btn-sm">
                            <i data-lucide="lock" class="h-4 w-4"></i> إغلاق
                        </button>
                        <div x-show="open" x-cloak @click.outside="open = false" class="absolute end-0 z-30 mt-2 w-64 rounded-xl border border-slate-200 bg-white p-3 shadow-xl">
                            <label class="label text-xs">النقدية الفعلية في الدرج</label>
                            <input type="number" step="0.01" min="0" wire:model="closingCash" class="input">
                            <button type="button" wire:click="closeShift" @click="open = false" class="btn btn-primary btn-sm mt-2 w-full">تأكيد الإغلاق الأعمى</button>
                        </div>
                    </div>
                </div>
            @else
                <div class="flex items-center gap-1">
                    <input type="number" step="0.01" min="0" wire:model="openingCash" class="input w-28 py-1.5" placeholder="رصيد الفكة">
                    <button type="button" wire:click="openShift" class="btn btn-primary btn-sm">فتح وردية</button>
                </div>
            @endif
            <button type="button" wire:click="hold" class="btn btn-ghost btn-sm">
                <i data-lucide="pause" class="h-4 w-4"></i> تعليق
            </button>
            <button type="button" wire:click="newSale" class="btn btn-ghost btn-sm">
                <i data-lucide="plus" class="h-4 w-4"></i> جديدة
            </button>
        </div>
    </div>

    @if ($message)
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm text-amber-800">{{ $message }}</div>
    @endif

    @if ($lastInvoiceId)
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <span class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4"></i> تم إصدار الفاتورة رقم {{ $lastInvoiceNumber }}</span>
            <a href="{{ route('company.invoices.print', ['company' => $companySlug, 'invoice' => $lastInvoiceId]) }}" target="_blank" class="btn btn-primary btn-sm">
                <i data-lucide="printer" class="h-4 w-4"></i> طباعة الفاتورة
            </a>
        </div>
    @endif

    {{-- Vehicle class --}}
    <div class="card p-4">
        <div class="mb-2 flex items-center justify-between">
            <p class="text-sm font-semibold text-slate-600">فئة السيارة</p>
            <span class="text-[11px] text-slate-400">الأسعار تتغير حسب الفئة</span>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach ($classes as $class)
                <button type="button" wire:click="selectClass({{ $class['id'] }})"
                        class="flex items-center gap-2 rounded-xl border px-4 py-2.5 text-sm font-semibold transition
                        {{ $vehicleClassId === $class['id'] ? 'border-brand-600 bg-brand-600 text-white shadow' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300' }}">
                    <i data-lucide="car" class="h-4 w-4"></i>
                    {{ $class['name'] }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Customer --}}
    <div class="card grid gap-3 p-4 md:grid-cols-12">
        <div class="md:col-span-6">
            <label class="label">البحث عن عميل (جوال / لوحة)</label>
            <div class="flex gap-2">
                <input type="text" wire:model="search" wire:keydown.enter="searchCustomer" class="input" placeholder="05xxxxxxxx أو ABC-1234">
                <button type="button" wire:click="searchCustomer" class="btn btn-primary">
                    <i data-lucide="search" class="h-4 w-4"></i>
                </button>
            </div>
        </div>

        <div class="md:col-span-3">
            <label class="label">لوحة السيارة</label>
            <input type="text" wire:model="plate" class="input" placeholder="اختياري">
        </div>

        <div class="md:col-span-3 flex flex-col justify-end">
            @if ($customerId)
                <div class="flex items-center justify-between rounded-xl bg-brand-50 px-3 py-2 text-sm">
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-brand-800">{{ $customerName }}</p>
                        <p class="truncate text-[11px] text-brand-600" dir="ltr">{{ $customerPhone }}</p>
                    </div>
                    <button type="button" wire:click="clearCustomer" class="text-brand-500 hover:text-rose-500">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>
            @else
                <div class="rounded-xl bg-slate-50 px-3 py-2 text-center text-xs text-slate-500">عميل عابر / Walk-in</div>
            @endif
        </div>

        @if ($vehicles !== [])
            <div class="md:col-span-12 flex flex-wrap gap-2">
                @foreach ($vehicles as $vehicle)
                    <button type="button" wire:click="selectVehicle({{ $vehicle['id'] }})"
                            class="badge border {{ $vehicleId === $vehicle['id'] ? 'border-brand-500 bg-brand-50 text-brand-700' : 'border-slate-200 bg-white text-slate-500' }}">
                        {{ $vehicle['label'] }}
                    </button>
                @endforeach
            </div>
        @endif

        @if (! $customerId)
            <div class="md:col-span-12 grid gap-2 rounded-xl bg-slate-50 p-3 sm:grid-cols-3">
                <input type="text" wire:model="customerName" class="input" placeholder="اسم العميل الجديد">
                <input type="text" wire:model="customerPhone" class="input" placeholder="رقم الجوال">
                <button type="button" wire:click="createCustomer" class="btn btn-ghost">إضافة عميل سريع</button>
            </div>
        @endif
    </div>

    <div class="grid gap-4 xl:grid-cols-5">
        {{-- Catalog --}}
        <div class="space-y-4 xl:col-span-3">
            @forelse ($grouped as $category => $items)
                <div class="card p-4">
                    <h3 class="mb-3 flex items-center gap-2 text-sm font-bold text-slate-700">
                        <i data-lucide="sparkles" class="h-4 w-4 text-brand-500"></i> {{ $category }}
                    </h3>
                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($items as $service)
                            <button type="button" wire:click="addService({{ $service['id'] }})"
                                    @disabled(! $service['available'])
                                    class="group flex flex-col rounded-xl border border-slate-200 bg-white p-3 text-right transition hover:border-brand-400 hover:shadow-sm disabled:cursor-not-allowed disabled:opacity-50">
                                <span class="text-sm font-semibold text-slate-700">{{ $service['name'] }}</span>
                                <span class="mt-1 text-[11px] text-slate-400">{{ $service['duration'] }} دقيقة</span>
                                <span class="mt-2 flex items-center justify-between">
                                    <span class="text-base font-bold text-brand-700">{{ number_format($service['price'], 2) }} <span class="text-[10px] text-slate-400">ر.س</span></span>
                                    @if (! $service['available'])
                                        <span class="text-[10px] font-semibold text-rose-500">غير متاحة</span>
                                    @else
                                        <i data-lucide="plus-circle" class="h-5 w-5 text-slate-300 group-hover:text-brand-500"></i>
                                    @endif
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @empty
                <x-empty title="لا توجد خدمات" description="أضف الخدمات من صفحة الكتالوج." icon="sparkles" />
            @endforelse

            @if ($bundles !== [])
                <div class="card p-4">
                    <h3 class="mb-3 flex items-center gap-2 text-sm font-bold text-slate-700">
                        <i data-lucide="gift" class="h-4 w-4 text-amber-500"></i> الباقات
                    </h3>
                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($bundles as $bundle)
                            <button type="button" wire:click="addBundle({{ $bundle['id'] }})" class="flex flex-col rounded-xl border border-amber-200 bg-amber-50/50 p-3 text-right transition hover:border-amber-400">
                                <span class="text-sm font-semibold text-slate-700">{{ $bundle['name'] }}</span>
                                <span class="mt-2 text-base font-bold text-amber-700">{{ number_format($bundle['price'], 2) }} <span class="text-[10px]">ر.س</span></span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($products !== [])
                <div class="card p-4">
                    <h3 class="mb-3 flex items-center gap-2 text-sm font-bold text-slate-700">
                        <i data-lucide="package" class="h-4 w-4 text-sky-500"></i> منتجات التجزئة
                    </h3>
                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($products as $product)
                            <button type="button" wire:click="addProduct({{ $product['id'] }})" class="flex items-center justify-between rounded-xl border border-slate-200 bg-white p-3 text-right transition hover:border-sky-400">
                                <span class="text-sm font-semibold text-slate-700">{{ $product['name'] }}</span>
                                <span class="text-sm font-bold text-sky-700">{{ number_format($product['price'], 2) }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($plans !== [])
                <div class="card p-4">
                    <h3 class="mb-3 flex items-center gap-2 text-sm font-bold text-slate-700">
                        <i data-lucide="ticket" class="h-4 w-4 text-violet-500"></i> بيع اشتراكات
                    </h3>
                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($plans as $plan)
                            <button type="button" wire:click="addSubscription({{ $plan['id'] }})" class="flex flex-col rounded-xl border border-violet-200 bg-violet-50/40 p-3 text-right transition hover:border-violet-400">
                                <span class="text-sm font-semibold text-slate-700">{{ $plan['name'] }}</span>
                                <span class="mt-1 text-[11px] text-slate-400">{{ $plan['visits'] }} زيارة</span>
                                <span class="mt-2 text-base font-bold text-violet-700">{{ number_format($plan['price'], 2) }} <span class="text-[10px]">ر.س</span></span>
                            </button>
                        @endforeach
                    </div>
                    @if (! $customerId)
                        <p class="mt-2 text-[11px] text-amber-600">اختر عميلاً مسجّلاً أولاً لبيع الاشتراك.</p>
                    @endif
                </div>
            @endif
        </div>

        {{-- Cart & checkout --}}
        <div class="space-y-4 xl:col-span-2">
            <div class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                    <h3 class="flex items-center gap-2 text-sm font-bold text-slate-700">
                        <i data-lucide="shopping-cart" class="h-4 w-4 text-brand-500"></i> سلة الفاتورة
                    </h3>
                    <span class="badge bg-slate-100 text-slate-600">{{ count($cart) }} بند</span>
                </div>

                <div class="max-h-[420px] divide-y divide-slate-100 overflow-y-auto">
                    @forelse ($cart as $line)
                        <div class="p-3" wire:key="line-{{ $line['key'] }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-700">{{ $line['name'] }}</p>
                                    <p class="mt-0.5 text-[11px] text-slate-400">
                                        {{ number_format($line['unit_price'], 2) }} ر.س
                                        @if ($line['is_covered_by_subscription'])
                                            · <span class="text-emerald-600">مغطاة باشتراك</span>
                                        @endif
                                    </p>
                                </div>
                                <button type="button" wire:click="removeLine('{{ $line['key'] }}')" class="text-slate-300 hover:text-rose-500">
                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                                </button>
                            </div>

                            <div class="mt-2 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1">
                                    <button type="button" wire:click="decrement('{{ $line['key'] }}')" class="grid h-7 w-7 place-items-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50">−</button>
                                    <span class="w-8 text-center text-sm font-semibold">{{ $line['quantity'] }}</span>
                                    <button type="button" wire:click="increment('{{ $line['key'] }}')" @disabled($line['is_covered_by_subscription']) class="grid h-7 w-7 place-items-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 disabled:opacity-40">+</button>
                                </div>

                                @if (in_array($line['kind'], ['service', 'bundle']))
                                    <select wire:change="assignEmployee('{{ $line['key'] }}', $event.target.value)" class="input w-32 py-1 text-xs">
                                        <option value="">العامل</option>
                                        @foreach ($employees as $employee)
                                            <option value="{{ $employee['id'] }}" @selected($line['assigned_employee_id'] === $employee['id'])>{{ $employee['name'] }}</option>
                                        @endforeach
                                    </select>
                                @endif

                                @php
                                    $cover = ! $line['is_covered_by_subscription']
                                        ? collect($availableSubscriptions)->first(fn ($sub) => in_array($line['service_id'] ?? null, $sub['service_ids'], true))
                                        : null;
                                @endphp

                                @if ($cover)
                                    <button type="button" wire:click="coverWithSubscription('{{ $line['key'] }}')" class="badge bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">
                                        <i data-lucide="ticket" class="h-3 w-3"></i> اشتراك
                                    </button>
                                @endif

                                <span class="text-sm font-bold text-slate-800">{{ number_format($line['unit_price'] * $line['quantity'], 2) }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="px-4 py-10 text-center text-sm text-slate-400">
                            <i data-lucide="shopping-basket" class="mx-auto mb-2 h-8 w-8 text-slate-300"></i>
                            السلة فارغة — اختر خدمة للبدء
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="card space-y-3 p-4">
                <div class="flex gap-2">
                    <input type="text" wire:model="discountCode" class="input" placeholder="كود الخصم (مثال WELCOME10)">
                    <button type="button" wire:click="applyDiscountCode" class="btn btn-ghost btn-sm">تطبيق</button>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="label text-xs">نوع الخصم</label>
                        <select wire:model="discountType" class="input">
                            <option value="percent">نسبة %</option>
                            <option value="fixed">مبلغ ثابت</option>
                        </select>
                    </div>
                    <div>
                        <label class="label text-xs">قيمة الخصم</label>
                        <input type="number" step="0.01" min="0" wire:model.live="discountValue" class="input">
                    </div>
                </div>

                <div class="space-y-1.5 rounded-xl bg-slate-50 p-3 text-sm">
                    <div class="flex justify-between text-slate-500"><span>المجموع الفرعي</span><span>{{ number_format($subtotal, 2) }}</span></div>
                    <div class="flex justify-between text-rose-500"><span>الخصم</span><span>− {{ number_format($discount, 2) }}</span></div>
                    <div class="flex justify-between text-slate-500"><span>ضريبة القيمة المضافة</span><span>{{ number_format($vat, 2) }}</span></div>
                    <div class="mt-1 flex justify-between border-t border-slate-200 pt-2 text-base font-bold text-slate-800"><span>الإجمالي</span><span>{{ number_format($total, 2) }} ر.س</span></div>
                </div>
            </div>

            <div class="card space-y-3 p-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-700">الدفع</h3>
                    <button type="button" wire:click="fillFullPayment" class="text-xs font-semibold text-brand-600 hover:underline">دفع كامل</button>
                </div>

                @foreach ($payments as $index => $payment)
                    <div class="flex items-center gap-2" wire:key="pay-{{ $index }}">
                        <select wire:model="payments.{{ $index }}.method" class="input w-28">
                            <option value="cash">نقدي</option>
                            <option value="pos_card">شبكة/فيزا</option>
                            <option value="wallet">المحفظة</option>
                            <option value="bank_transfer">تحويل</option>
                        </select>
                        <input type="number" step="0.01" min="0" wire:model.live="payments.{{ $index }}.amount" class="input flex-1" placeholder="المبلغ">
                        @if (count($payments) > 1)
                            <button type="button" wire:click="removePaymentRow({{ $index }})" class="text-slate-300 hover:text-rose-500"><i data-lucide="x" class="h-4 w-4"></i></button>
                        @endif
                    </div>
                @endforeach

                <button type="button" wire:click="addPaymentRow" class="text-xs font-semibold text-slate-500 hover:text-brand-600">+ دفع مقسّم</button>

                <div class="flex justify-between text-sm text-slate-500"><span>المدفوع</span><span>{{ number_format($paid, 2) }}</span></div>
                @if ($change > 0)
                    <div class="flex justify-between text-sm font-semibold text-emerald-600"><span>الفكة</span><span>{{ number_format($change, 2) }}</span></div>
                @endif

                <button type="button" wire:click="save" wire:loading.attr="disabled" class="btn btn-primary w-full py-3 text-base">
                    <i data-lucide="check-circle" class="h-5 w-5"></i>
                    إصدار الفاتورة
                </button>
            </div>
        </div>
    </div>
</div>