<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2>Pertandingan</h2>
            <a href="{{ route('sessions.index') }}" class="btn btn-court"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg> Buat pertandingan</a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <p role="status" class="mb-6 rounded-md bg-court-100 px-4 py-3 text-sm font-medium text-court-800">{{ session('success') }}</p>
            @endif

            <form method="GET" action="{{ route('matches.index') }}" class="mb-6 grid gap-3 sm:grid-cols-[1fr_auto_auto_auto]">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama pemain" aria-label="Cari nama pemain" class="rounded-md">
                <select name="status" aria-label="Status" class="rounded-md" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    <option value="ongoing" @selected(request('status') === 'ongoing')>Berlangsung</option>
                    <option value="completed" @selected(request('status') === 'completed')>Selesai</option>
                </select>
                <select name="session" aria-label="Sesi" class="rounded-md" onchange="this.form.submit()">
                    <option value="">Semua sesi</option>
                    @foreach(App\Models\Session::latest('session_date')->take(10)->get() as $session)
                        <option value="{{ $session->id }}" @selected(request('session') == $session->id)>{{ $session->session_date->format('d M Y') }}, {{ $session->location }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-ink">Cari</button>
            </form>

            @if($matches->count())
                <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    @foreach($matches as $match)
                        <x-court :match="$match" :title="$match->session->session_date->format('d M Y').', Lapangan '.$match->court_no">
                            <div class="flex items-center justify-between gap-3">
                                <span class="truncate text-sm text-gray-500">{{ $match->session->location }}</span>
                                <span class="flex gap-1">
                                    <a href="{{ route('matches.show', $match) }}" class="btn btn-line">Detail</a>
                                    @if($match->status !== 'completed')
                                        <a href="{{ route('matches.edit', $match) }}" class="btn btn-court">Input skor</a>
                                    @endif
                                </span>
                            </div>
                        </x-court>
                    @endforeach
                </div>
            @else
                <p class="panel p-12 text-center text-gray-600">
                    {{ request()->hasAny(['search', 'status', 'session']) ? 'Tidak ada pertandingan yang cocok dengan pencarian ini.' : 'Belum ada pertandingan. Buka sebuah sesi untuk membuat pertandingan pertama.' }}
                </p>
            @endif

            <div class="mt-6">{{ $matches->links() }}</div>
        </div>
    </div>
</x-app-layout>
