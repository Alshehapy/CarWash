@props(['label', 'value', 'icon' => 'activity', 'tone' => 'teal', 'hint' => null, 'prefix' => null])

@php
    $tones = [
        'teal' => 'bg-teal-50 text-teal-700 ring-teal-100',
        'amber' => 'bg-amber-50 text-amber-700 ring-amber-100',
        'rose' => 'bg-rose-50 text-rose-700 ring-rose-100',
        'indigo' => 'bg-indigo-50 text-indigo-700 ring-indigo-100',
        'sky' => 'bg-sky-50 text-sky-700 ring-sky-100',
        'slate' => 'bg-slate-100 text-slate-700 ring-slate-200',
    ];
@endphp

<div class="card p-5">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="truncate text-sm text-slate-500">{{ $label }}</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
                @if ($prefix)<span class="text-base font-semibold text-slate-400">{{ $prefix }}</span>@endif{{ $value }}
            </p>
            @if ($hint)
                <p class="mt-1 text-xs text-slate-400">{{ $hint }}</p>
            @endif
        </div>
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl ring-1 {{ $tones[$tone] ?? $tones['teal'] }}">
            <i data-lucide="{{ $icon }}" class="h-5 w-5"></i>
        </span>
    </div>
</div>