@extends('layouts.app')

@section('title', 'الإشعارات')
@section('subtitle', 'مركز التنبيهات الداخلية')

@section('content')
    <div class="flex justify-end">
        <form method="POST" action="{{ route('company.notifications.read-all', ['company' => $currentCompany->slug]) }}">
            @csrf
            <button class="btn btn-ghost btn-sm"><i data-lucide="check-check" class="h-4 w-4"></i> تعليم الكل كمقروء</button>
        </form>
    </div>

    <div class="card mt-4 divide-y divide-slate-100 overflow-hidden">
        @forelse ($notifications as $notification)
            <a href="{{ route('company.notifications.read', ['company' => $currentCompany->slug, 'notification' => $notification->id]) }}" class="flex items-start gap-3 p-4 transition hover:bg-slate-50 {{ $notification->read_at ? 'opacity-70' : '' }}">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $notification->read_at ? 'bg-slate-100 text-slate-400' : 'bg-brand-50 text-brand-600' }}">
                    <i data-lucide="{{ $notification->data['icon'] ?? 'bell' }}" class="h-5 w-5"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-slate-800">{{ $notification->data['title'] ?? 'تنبيه' }}</p>
                    <p class="text-sm text-slate-500">{{ $notification->data['body'] ?? '' }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">{{ $notification->created_at->diffForHumans() }}</p>
                </div>
                @unless ($notification->read_at)
                    <span class="mt-1 h-2 w-2 rounded-full bg-brand-500"></span>
                @endunless
            </a>
        @empty
            <div class="p-6"><x-empty title="لا توجد إشعارات" icon="bell" /></div>
        @endforelse
    </div>

    <div class="mt-4">{{ $notifications->links() }}</div>
@endsection