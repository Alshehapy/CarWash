@props(['status'])

@php
    $map = [
        'paid' => ['مدفوعة', 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100'],
        'unpaid' => ['غير مدفوعة', 'bg-rose-50 text-rose-700 ring-1 ring-rose-100'],
        'partial' => ['مدفوعة جزئياً', 'bg-amber-50 text-amber-700 ring-1 ring-amber-100'],
        'cancelled' => ['ملغاة', 'bg-slate-100 text-slate-600 ring-1 ring-slate-200'],
        'refunded' => ['مستردة', 'bg-violet-50 text-violet-700 ring-1 ring-violet-100'],
        'draft' => ['مسودة', 'bg-slate-100 text-slate-600 ring-1 ring-slate-200'],
        'active' => ['فعّال', 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100'],
        'exhausted' => ['مستنفد', 'bg-amber-50 text-amber-700 ring-1 ring-amber-100'],
        'expired' => ['منتهي', 'bg-rose-50 text-rose-700 ring-1 ring-rose-100'],
        'pending' => ['معلق', 'bg-amber-50 text-amber-700 ring-1 ring-amber-100'],
        'confirmed' => ['مؤكد', 'bg-sky-50 text-sky-700 ring-1 ring-sky-100'],
        'in_progress' => ['جارٍ', 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-100'],
        'completed' => ['مكتمل', 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100'],
        'no_show' => ['لم يحضر', 'bg-slate-100 text-slate-600 ring-1 ring-slate-200'],
        'open' => ['مفتوحة', 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100'],
        'closed' => ['مغلقة', 'bg-slate-100 text-slate-600 ring-1 ring-slate-200'],
        'posted' => ['مرحّل', 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100'],
        'approved' => ['معتمد', 'bg-sky-50 text-sky-700 ring-1 ring-sky-100'],
        'suspended' => ['موقوف', 'bg-rose-50 text-rose-700 ring-1 ring-rose-100'],
        'trial' => ['تجريبي', 'bg-amber-50 text-amber-700 ring-1 ring-amber-100'],
    ];

    [$label, $classes] = $map[$status] ?? [$status, 'bg-slate-100 text-slate-600 ring-1 ring-slate-200'];
@endphp

<span class="badge {{ $classes }}">{{ $label }}</span>