@php
    $isActive = function (string $route): bool {
        if (request()->routeIs($route)) {
            return true;
        }

        return str_contains($route, '.index') && request()->routeIs(str_replace('.index', '.*', $route));
    };
@endphp

<nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
    @foreach ($nav as $item)
        @if ($item['can'])
            @can($item['can'])
                <a href="{{ route($item['route'], ['company' => $c]) }}"
                   class="nav-link {{ $isActive($item['route']) ? 'nav-link-active' : '' }}">
                    <i data-lucide="{{ $item['icon'] }}" class="h-5 w-5 shrink-0"></i>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endcan
        @else
            <a href="{{ route($item['route'], ['company' => $c]) }}"
               class="nav-link {{ $isActive($item['route']) ? 'nav-link-active' : '' }}">
                <i data-lucide="{{ $item['icon'] }}" class="h-5 w-5 shrink-0"></i>
                <span>{{ $item['label'] }}</span>
            </a>
        @endif
    @endforeach
</nav>