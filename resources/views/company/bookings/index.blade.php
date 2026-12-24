@extends('layouts.app')

@section('title', 'الحجوزات')
@section('subtitle', 'إدارة مواعيد العملاء وطاقة الفروع')

@section('content')
    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat label="حجوزات اليوم" :value="$stats['today']" icon="calendar" tone="teal" />
        <x-stat label="بانتظار التأكيد" :value="$stats['pending']" icon="clock" tone="amber" />
        <x-stat label="مؤكدة" :value="$stats['confirmed']" icon="calendar-check" tone="indigo" />
    </div>

    <div class="card mt-4 p-4">
        <form method="GET" class="grid gap-3 md:grid-cols-12">
            <div class="md:col-span-3">
                <label class="label">التاريخ</label>
                <input type="date" name="date" value="{{ request('date') }}" class="input">
            </div>
            <div class="md:col-span-3">
                <label class="label">الحالة</label>
                <select name="status" class="input">
                    <option value="">الكل</option>
                    @foreach (['pending' => 'معلق', 'confirmed' => 'مؤكد', 'in_progress' => 'جارٍ', 'completed' => 'مكتمل', 'cancelled' => 'ملغى'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3">
                <label class="label">الفرع</label>
                <select name="branch_id" class="input">
                    <option value="">كل الفروع</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end md:col-span-3">
                <button type="submit" class="btn btn-primary">تصفية</button>
            </div>
        </form>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="table-th">الموعد</th>
                        <th class="table-th">العميل</th>
                        <th class="table-th">الفرع</th>
                        <th class="table-th">الخدمات</th>
                        <th class="table-th">المصدر</th>
                        <th class="table-th">الحالة</th>
                        <th class="table-th"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($bookings as $booking)
                        <tr class="hover:bg-slate-50/60">
                            <td class="table-td text-xs text-slate-500">{{ $booking->starts_at->format('Y-m-d H:i') }}</td>
                            <td class="table-td">
                                <p class="font-semibold text-slate-700">{{ $booking->customer?->name ?? $booking->customer_name }}</p>
                                <p class="font-mono text-[11px] text-slate-400" dir="ltr">{{ $booking->customer?->phone ?? $booking->customer_phone }}</p>
                            </td>
                            <td class="table-td">{{ $booking->branch?->name }}</td>
                            <td class="table-td text-xs text-slate-500">{{ $booking->services->pluck('service.name_ar')->filter()->join(' · ') }}</td>
                            <td class="table-td text-xs">{{ ['web' => 'الموقع', 'manager' => 'المدير', 'walk_in' => 'حضور مباشر'][$booking->source] ?? $booking->source }}</td>
                            <td class="table-td"><x-status-badge :status="$booking->status" /></td>
                            <td class="table-td">
                                <div class="flex items-center gap-2">
                                    @if ($booking->invoice_id)
                                        <a href="{{ route('company.invoices.show', ['company' => $currentCompany->slug, 'invoice' => $booking->invoice_id]) }}" class="btn btn-ghost btn-sm">الفاتورة</a>
                                    @endif
                                    @can('bookings.update')
                                        <form method="POST" action="{{ route('company.bookings.status', ['company' => $currentCompany->slug, 'booking' => $booking]) }}">
                                            @csrf
                                            <select name="status" onchange="this.form.submit()" class="input w-28 py-1 text-xs">
                                                @foreach (['pending' => 'معلق', 'confirmed' => 'مؤكد', 'in_progress' => 'جارٍ', 'completed' => 'مكتمل', 'cancelled' => 'ملغى', 'no_show' => 'لم يحضر'] as $value => $label)
                                                    <option value="{{ $value }}" @selected($booking->status === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10"><x-empty title="لا توجد حجوزات" description="ستظهر الحجوزات الواردة من بوابة الحجز هنا." icon="calendar-clock" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $bookings->links() }}</div>
    </div>
@endsection