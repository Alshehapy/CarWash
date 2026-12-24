@props(['title' => 'لا توجد بيانات', 'description' => null, 'icon' => 'inbox'])

<div class="flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-slate-200 bg-white/60 px-6 py-14 text-center">
    <span class="grid h-14 w-14 place-items-center rounded-full bg-slate-100 text-slate-400">
        <i data-lucide="{{ $icon }}" class="h-6 w-6"></i>
    </span>
    <div>
        <p class="font-semibold text-slate-700">{{ $title }}</p>
        @if ($description)
            <p class="mt-1 text-sm text-slate-400">{{ $description }}</p>
        @endif
    </div>
    <div class="mt-2">{{ $slot }}</div>
</div>