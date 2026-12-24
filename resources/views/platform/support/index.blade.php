@extends('layouts.platform')

@section('title', 'تذاكر الدعم الفني')
@section('subtitle', 'طلبات الشركات وردود الدعم')

@section('content')
    <div class="grid gap-4 sm:grid-cols-3">
        @foreach ([['مفتوحة', $stats['open'], 'life-buoy'], ['تم الرد', $stats['replied'], 'message-square'], ['مغلقة', $stats['closed'], 'check-circle-2']] as $card)
            <div class="rounded-2xl border border-white/10 bg-slate-900 p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-slate-400">{{ $card[0] }}</p>
                        <p class="mt-1 text-2xl font-bold">{{ $card[1] }}</p>
                    </div>
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-white/5 text-violet-300"><i data-lucide="{{ $card[2] }}" class="h-5 w-5"></i></span>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4 space-y-4">
        @forelse ($tickets as $ticket)
            <div class="rounded-2xl border border-white/10 bg-slate-900 p-5">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-semibold">{{ $ticket->subject }}</p>
                        <p class="text-[11px] text-slate-400">{{ $ticket->company?->name_ar }} · {{ $ticket->user?->name }} · {{ $ticket->created_at->format('Y-m-d H:i') }} · أولوية: {{ $ticket->priority }}</p>
                    </div>
                    <x-status-badge :status="$ticket->status" />
                </div>
                <p class="mt-3 text-sm text-slate-300">{{ $ticket->message }}</p>

                <form method="POST" action="{{ route('platform.support.reply', $ticket) }}" class="mt-4 space-y-2">
                    @csrf
                    <textarea name="admin_reply" rows="3" class="w-full rounded-xl border border-white/10 bg-slate-950 px-3 py-2 text-sm text-white" placeholder="الرد...">{{ $ticket->admin_reply }}</textarea>
                    <div class="flex items-center gap-2">
                        <select name="status" class="rounded-xl border border-white/10 bg-slate-950 px-3 py-2 text-sm text-white">
                            <option value="replied" @selected($ticket->status === 'replied')>تم الرد</option>
                            <option value="open" @selected($ticket->status === 'open')>مفتوحة</option>
                            <option value="closed" @selected($ticket->status === 'closed')>مغلقة</option>
                        </select>
                        <button class="btn bg-violet-600 text-white hover:bg-violet-500">حفظ الرد</button>
                    </div>
                </form>
            </div>
        @empty
            <div class="rounded-2xl border border-white/10 bg-slate-900 p-10 text-center text-slate-400">لا توجد تذاكر حالياً.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $tickets->links() }}</div>
@endsection