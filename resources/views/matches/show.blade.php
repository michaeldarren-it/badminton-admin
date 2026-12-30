<x-app-layout>
    <x-slot name="header">
        <h2>Lapangan {{ $match->court_no }}</h2>
        <p class="mt-2 text-gray-600">{{ $match->session->location }}, {{ $match->session->session_date->format('d M Y') }}, mulai {{ $match->started_at?->format('H:i') ?? '-' }}</p>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <p role="status" class="mb-6 rounded-md bg-court-100 px-4 py-3 text-sm font-medium text-court-800">{{ session('success') }}</p>
            @endif

            <x-court :match="$match" class="max-w-4xl" />

            <div class="mt-6 max-w-4xl space-y-6">
                @if($match->winner_team)
                    <p class="text-lg">
                        <span class="font-semibold">Pemenang: {{ $match->matchPlayers->where('team_no', $match->winner_team)->map(fn ($mp) => $mp->player->name)->join(' dan ') }}</span>
                    </p>
                @elseif($match->status === 'completed')
                    <p class="text-lg font-semibold">Seri</p>
                @endif

                @if($match->notes)
                    <div class="panel p-5">
                        <h3 class="panel-title">Catatan</h3>
                        <p class="mt-2 text-gray-700">{{ $match->notes }}</p>
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-3">
                    @if(!$match->ended_at)
                        <a href="{{ route('matches.edit', $match) }}" class="btn btn-court">Input skor</a>
                    @endif
                    <a href="{{ route('sessions.show', $match->session) }}" class="btn btn-line">Kembali ke sesi</a>
                    @if(!$match->ended_at)
                        <form action="{{ route('matches.destroy', $match) }}" method="POST" class="ml-auto" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pertandingan ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Batalkan pertandingan</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
