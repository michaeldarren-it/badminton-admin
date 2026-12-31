@php
    $links = [
        ['dashboard', 'dashboard', 'Dashboard', 'Home', 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        ['players.index', 'players.*', 'Pemain', 'Pemain', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
        ['sessions.index', 'sessions.*', 'Sesi Bermain', 'Sesi', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
        ['matches.index', 'matches.*', 'Pertandingan', 'Match', 'M3 6h18v12H3z M12 4v16 M7 6v12 M17 6v12 M3 12h4 M17 12h4'],
        ['financial.index', 'financial.*', 'Keuangan', 'Uang', 'M3 7h18v10H3z M12 14a2 2 0 100-4 2 2 0 000 4z M6 10v4 M18 10v4'],
    ];
@endphp

<nav class="border-b border-court-300 bg-black text-gray-900 sm:sticky sm:top-0 sm:z-50">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-6 px-4 sm:px-6 lg:px-8">
        <a href="{{ route('dashboard') }}" class="flex shrink-0 items-center gap-3">
            <img src="{{ asset('icons/ace-mark.png') }}" alt="ACE" width="609" height="640" class="h-11 w-auto">
            <span class="text-sm font-semibold text-gray-600 sm:hidden lg:inline">Admin</span>
        </a>

        <div class="hidden h-full flex-1 sm:flex">
            @foreach($links as [$route, $pattern, $label])
                <a href="{{ route($route) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif
                   class="relative flex items-center whitespace-nowrap px-3 text-[13px] font-bold uppercase tracking-wider transition-colors lg:px-4 {{ request()->routeIs($pattern) ? 'text-court-600 after:absolute after:inset-x-3 after:-bottom-px after:h-0.5 after:bg-court-600' : 'text-gray-900 hover:text-court-600' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="relative shrink-0" x-data="{ open: false }" @keydown.escape="open = false">
            <button type="button" @click="open = !open" :aria-expanded="open" class="flex items-center gap-3 rounded-md py-1 text-sm">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-court-600 font-bold text-black">{{ mb_substr(Auth::user()->name, 0, 1) }}</span>
                <span class="hidden font-medium md:block">{{ Auth::user()->name }}</span>
                <span class="sr-only">Menu akun</span>
            </button>
            <div x-show="open" x-cloak style="display: none" @click.away="open = false" x-transition.opacity.duration.150ms
                 class="absolute right-0 top-12 z-50 w-48 rounded-xl border border-gray-200 bg-panel py-1 text-gray-800 shadow-lg">
                <a href="{{ route('profile.edit') }}" class="block px-4 py-3 text-sm hover:bg-gray-100">Profil</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="block w-full px-4 py-3 text-left text-sm hover:bg-gray-100">Keluar</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Phone tab bar --}}
    <div class="fixed inset-x-0 bottom-0 z-50 grid grid-cols-5 border-t border-gray-200 bg-black pb-[env(safe-area-inset-bottom)] sm:hidden">
        @foreach($links as [$route, $pattern, $label, $short, $icon])
            <a href="{{ route($route) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif
               class="flex flex-col items-center gap-1 border-t-2 py-2 text-xs font-medium {{ request()->routeIs($pattern) ? 'border-court-600 text-court-600' : 'border-transparent text-gray-600' }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                {{ $short }}
            </a>
        @endforeach
    </div>
</nav>
