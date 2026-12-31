@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

    {{-- Today's session --}}
    <section class="relative isolate overflow-hidden rounded-xl border border-gray-200 bg-panel">
        <img src="{{ asset('icons/ace-mark.png') }}" alt="" width="609" height="640" class="pointer-events-none absolute -right-10 -top-16 -z-10 h-[26rem] w-auto max-w-none opacity-[.06]">
        @if($activeSession)
            <div class="flex flex-wrap items-end justify-between gap-4 p-5 sm:p-8">
                <div>
                    <p class="text-sm text-gray-600">Sesi hari ini, {{ $activeSession->session_date->format('d M Y') }}</p>
                    <h1 class="mt-1 font-display text-4xl sm:text-6xl">{{ $activeSession->location }}</h1>
                    <p class="mt-2 text-sm text-gray-600">{{ $activeSession->attendances->where('has_arrived', true)->count() }} dari {{ $activeSession->attendances->count() }} pemain hadir, {{ $liveMatches->count() }} dari {{ $activeSession->courts_count }} lapangan terpakai</p>
                </div>
                <a href="{{ route('sessions.show', $activeSession) }}" class="btn btn-court">Kelola sesi</a>
            </div>
            @if($liveMatches->count())
                <div class="grid gap-4 px-5 pb-5 sm:grid-cols-[repeat(auto-fit,minmax(20rem,1fr))] sm:px-8 sm:pb-8">
                    @foreach($liveMatches as $match)
                        <x-court :match="$match" />
                    @endforeach
                </div>
            @endif
        @else
            <div class="relative overflow-hidden p-5 sm:p-8">
                <div class="relative max-w-md">
                    <h1 class="font-display text-4xl sm:text-6xl">Belum ada sesi hari ini</h1>
                    <p class="mt-3 text-gray-600">
                        @if($upcomingSessions->count())
                            Sesi berikutnya {{ $upcomingSessions->first()->session_date->format('d M Y') }} di {{ $upcomingSessions->first()->location }}.
                        @else
                            Buat sesi, daftarkan pemain, lalu bagi mereka ke lapangan.
                        @endif
                    </p>
                    <a href="{{ route('sessions.create') }}" class="btn btn-court mt-6">Buat sesi</a>
                </div>
            </div>
        @endif
    </section>

    {{-- Totals --}}
    <dl class="mt-6 grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-gray-200 bg-gray-200 lg:grid-cols-4">
        <div class="bg-panel p-4 sm:p-5">
            <dt class="text-sm text-gray-600">Pemain aktif</dt>
            <dd class="tabular mt-1 font-display text-3xl">{{ $totalPlayers }}</dd>
            <dd class="mt-1 text-xs text-gray-500">{{ $totalMembers }} member, {{ $totalNonMembers }} non-member</dd>
        </div>
        <div class="bg-panel p-4 sm:p-5">
            <dt class="text-sm text-gray-600">Sesi</dt>
            <dd class="tabular mt-1 font-display text-3xl">{{ $totalSessions }}</dd>
            <dd class="mt-1 text-xs text-gray-500">Sejak awal</dd>
        </div>
        <div class="bg-panel p-4 sm:p-5">
            <dt class="text-sm text-gray-600">Pertandingan</dt>
            <dd class="tabular mt-1 font-display text-3xl">{{ $totalMatches }}</dd>
            <dd class="mt-1 text-xs text-gray-500">{{ $todayMatches }} hari ini</dd>
        </div>
        <div class="bg-panel p-4 sm:p-5">
            <dt class="text-sm text-gray-600">Pendapatan bersih</dt>
            <dd class="tabular mt-1 font-display text-3xl normal-case">Rp {{ number_format($netIncome, 0, ',', '.') }}</dd>
            <dd class="mt-1 text-xs text-gray-500">Rp {{ number_format($todayIncome, 0, ',', '.') }} masuk hari ini</dd>
        </div>
    </dl>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_1.4fr]">
        <section class="panel">
            <div class="flex items-center justify-between px-5 pt-5">
                <h2 class="panel-title">Sesi terakhir</h2>
                <a href="{{ route('sessions.index') }}" class="text-sm font-medium text-court-700 hover:underline">Semua sesi</a>
            </div>
            <ul class="divide-y divide-gray-100 px-5 py-2">
                @forelse($recentSessions as $session)
                    <li>
                        <a href="{{ route('sessions.show', $session) }}" class="group flex items-center gap-4 py-3">
                            <x-date-block :date="$session->session_date" />
                            <span class="min-w-0">
                                <span class="block truncate font-medium group-hover:underline">{{ $session->location }}</span>
                                <span class="block text-sm text-gray-500">{{ $session->attendances->count() }} pemain</span>
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="py-8 text-center text-sm text-gray-500">Belum ada sesi</li>
                @endforelse
            </ul>
        </section>

        <section class="panel">
            <div class="flex items-center justify-between px-5 pt-5">
                <h2 class="panel-title">Pertandingan terakhir</h2>
                <a href="{{ route('matches.index') }}" class="text-sm font-medium text-court-700 hover:underline">Semua pertandingan</a>
            </div>
            <ul class="divide-y divide-gray-100 px-5 py-2">
                @forelse($recentMatches as $match)
                    <li><x-score-line :match="$match" /></li>
                @empty
                    <li class="py-8 text-center text-sm text-gray-500">Belum ada pertandingan</li>
                @endforelse
            </ul>
        </section>
    </div>

    <div class="mt-6 flex flex-wrap gap-3">
        <a href="{{ route('players.create') }}" class="btn btn-line">Tambah pemain</a>
        <a href="{{ route('financial.index') }}" class="btn btn-line">Lihat keuangan</a>
    </div>
</div>
@endsection
