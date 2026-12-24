@extends('layouts.app')

@section('title', 'الدعم الفني')
@section('subtitle', 'تذاكر الدعم والردود')

@section('content')
    <div class="flex justify-end">
        @can('support.create')
            <a href="{{ route('company.support.create', ['company' => $currentCompany->slug]) }}" class="btn btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> تذكرة جديدة</a>
        @endcan
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="divide-y divide-slate-100">
            @forelse ($tickets as $ticket)
                <div class="p-5">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold text-slate-800">{{ $ticket->subject }}</p>
                            <p class="text-[11px] text-slate-400">{{ $ticket->created_at->format('Y-m-d H:i') }} · {{ $ticket->user?->name }} · أولوية: {{ ['low' => 'منخفضة', 'normal' => 'عادية', 'high' => 'عالية'][$ticket->priority] ?? $ticket->priority }}</p>
                        </div>
                        <x-status-badge :status="$ticket->status" />
                    </div>
                    <p class="mt-2 text-sm text-slate-600">{{ $ticket->message }}</p>
                    @if ($ticket->admin_reply)
                        <div class="mt-3 rounded-xl bg-brand-50 p-3 text-sm text-brand-800">
                            <p class="mb-1 text-xs font-semibold">رد فريق الدعم:</p>
                            {{ $ticket->admin_reply }}
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-6"><x-empty title="لا توجد تذاكر" description="أرسل تذكرة وسيتواصل معك فريق الدعم." icon="life-buoy" /></div>
            @endforelse
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $tickets->links() }}</div>
    </div>
@endsection