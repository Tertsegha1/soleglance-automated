@php
    // Phone navigation: the five main sections within thumb reach.
    $tabs = [
        ['feed', 'feed', 'Feed', 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z'],
        ['trending.index', 'trending*', 'Trending', 'M3 17l6-6 4 4 8-8M15 7h6v6'],
        ['health.index', 'health*', 'Health', 'M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10zM9 11h2V9h2v2h2v2h-2v2h-2v-2H9z'],
        ['chat.index', 'chat*', 'Messages', 'M4 5h16v11H8l-4 4z'],
        ['friends.index', 'friends*', 'Friends', 'M16 19v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1M9 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm13 9v-1a4 4 0 0 0-3-3.9M16 4.1a3 3 0 0 1 0 5.8'],
    ];
@endphp
<nav class="md:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur border-t border-slate-200 pb-[env(safe-area-inset-bottom)]" aria-label="Main">
    <ul class="grid grid-cols-5">
        @foreach ($tabs as [$route, $pattern, $label, $icon])
            @php $active = request()->routeIs($pattern); @endphp
            <li>
                <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                   class="flex flex-col items-center justify-center gap-0.5 min-h-14 py-1.5 text-[11px] font-medium {{ $active ? 'text-indigo-700' : 'text-slate-500' }}">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ $active ? 2.2 : 1.7 }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                    {{ $label }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
