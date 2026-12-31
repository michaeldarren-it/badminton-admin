<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2>{{ $session->location }}</h2>
                <p class="mt-2 text-gray-600">{{ $session->session_date->format('d M Y') }}, {{ $session->courts_count }} lapangan, non-member Rp {{ number_format($session->per_visit_fee ?? 0, 0, ',', '.') }}</p>
                @if($session->notes)<p class="mt-1 text-sm text-gray-500">{{ $session->notes }}</p>@endif
            </div>
            <div class="flex gap-2">
                <a href="{{ route('sessions.index') }}" class="btn btn-line">Semua sesi</a>
                <a href="{{ route('sessions.edit', $session) }}" class="btn btn-ink">Edit sesi</a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="p-4 bg-court-50 border border-court-200 text-court-800 rounded-md text-sm flex items-center gap-2">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="p-4 bg-danger-50 border border-danger-200 text-danger-800 rounded-md text-sm flex items-center gap-2">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ session('error') }}
                </div>
            @endif

            {{-- Courts right now: every court of the hall, playing or empty --}}
            @php
                $liveMatches = $session->matches->where('status', '!=', 'completed')->sortBy('court_no');
                $courts = $liveMatches->groupBy('court_no')->union(collect(range(1, max(1, $session->courts_count)))->mapWithKeys(fn ($no) => [$no => []]))->sortKeys();
            @endphp
            <section aria-label="Lapangan" class="grid items-start gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach($courts as $courtNo => $courtMatches)
                @forelse($courtMatches as $match)
                    <x-court :match="$match">
                        <form action="{{ route('matches.update-score', $match) }}" method="POST" class="flex items-center gap-2">
                            @csrf
                            <input type="number" name="team1_score" min="0" max="100" inputmode="numeric" placeholder="0" aria-label="Skor tim mint" class="w-16 rounded-md border-b-4 border-b-court-500 text-center font-display">
                            <input type="number" name="team2_score" min="0" max="100" inputmode="numeric" placeholder="0" aria-label="Skor tim putih" class="w-16 rounded-md border-b-4 border-b-gray-900 text-center font-display">
                            <button type="submit" class="btn btn-court">Selesai</button>
                        </form>
                        <div class="mt-2 flex items-center justify-between text-sm">
                            <span class="text-gray-500">Skor boleh dikosongkan</span>
                            <span class="flex gap-1">
                                <a href="{{ route('matches.show', $match) }}" class="btn px-2 text-gray-700 hover:bg-gray-100">Detail</a>
                                <button type="submit" form="delete-match-{{ $match->id }}" class="btn btn-danger px-2">Hapus</button>
                            </span>
                        </div>
                    </x-court>
                @empty
                    <div class="flex flex-col overflow-hidden rounded-lg border border-gray-200 bg-panel">
                        <p class="flex justify-between px-4 py-3 text-sm"><span class="font-semibold">Lapangan {{ $courtNo }}</span><span class="text-xs leading-5 text-gray-500">Kosong</span></p>
                        <div class="bg-gray-50"><x-court-lines class="block w-full" /></div>
                    </div>
                @endforelse
                @endforeach
            </section>
            @foreach($session->matches as $match)
                <form id="delete-match-{{ $match->id }}" action="{{ route('matches.destroy', $match) }}" method="POST" class="hidden" onsubmit="return confirm('Hapus pertandingan ini?')">
                    @csrf @method('DELETE')
                </form>
            @endforeach

            <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
            {{-- ═══════════════════════════════════════════════════════════════
                 ARRIVAL CHECKLIST
            ════════════════════════════════════════════════════════════════ --}}
            @php
                $arrivedCount   = $session->attendances->where('has_arrived', true)->count();
                $totalRegistered = $session->attendances->count();

                $playingNowIds  = \App\Models\MatchPlayer::whereHas('match', fn($q) =>
                    $q->where('session_id', $session->id)->where('status', 'ongoing')
                )->pluck('player_id')->unique();

                // Play counts this session
                $playCounts = [];
                foreach ($session->attendances as $att) {
                    $playCounts[$att->player_id] = \App\Models\MatchPlayer::where('player_id', $att->player_id)
                        ->whereHas('match', fn($q) => $q->where('session_id', $session->id))
                        ->count();
                }
            @endphp

            <div class="panel overflow-hidden">
                <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="panel-title">Daftar Pemain</h3>
                        <p class="text-xs text-gray-400 mt-0.5">Centang pemain yang sudah datang ke lapangan</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="tabular text-sm font-semibold text-court-700">
                            {{ $arrivedCount }} / {{ $totalRegistered }} hadir
                        </span>
                        <button onclick="toggleAddPlayer()" class="btn btn-line">Tambah pemain</button>
                    </div>
                </div>

                {{-- Add player panel --}}
                <div id="addPlayerPanel" class="hidden border-b border-gray-100 p-4 bg-gray-50">
                    <form action="{{ route('sessions.check-in', $session) }}" method="POST" class="flex items-center gap-3">
                        @csrf
                        <select name="player_id" class="flex-1 px-3 py-2 text-sm border border-gray-300 rounded-md">
                            <option value="">Pilih pemain...</option>
                            @foreach($players as $p)
                                @if(!$session->attendances->pluck('player_id')->contains($p->id))
                                    <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->grade }}{{ $p->is_member ? ' · Member' : '' }})</option>
                                @endif
                            @endforeach
                        </select>
                        <button type="submit" class="px-4 py-2 bg-court-600 text-black text-sm rounded-md hover:bg-court-700">Tambah</button>
                        <button type="button" onclick="toggleAddPlayer()" class="px-3 py-2 border border-gray-300 text-sm rounded-md hover:bg-gray-100">Batal</button>
                    </form>
                </div>

                {{-- Hidden arrival form — submitted by JS only, no nested forms inside --}}
                <form action="{{ route('sessions.save-arrivals', $session) }}" method="POST" id="arrivalForm" class="hidden">
                    @csrf
                    <div id="arrivalInputs"></div>
                </form>

                {{-- Arrival checklist — plain divs, no wrapping form --}}
                <div class="p-4">
                    @if($session->attendances->count())
                        @php
                            $sorted = $session->attendances->sortByDesc('has_arrived')->sortByDesc(fn($a) => $playCounts[$a->player_id] ?? 0);
                        @endphp

                        <div class="flex items-center gap-3 mb-3 pb-3 border-b border-gray-100">
                            <span class="text-xs text-gray-500">Pilih cepat:</span>
                            <button type="button" onclick="checkAll(true)" class="text-xs text-court-600 hover:underline">Semua hadir</button>
                            <button type="button" onclick="checkAll(false)" class="text-xs text-danger-500 hover:underline">Reset semua</button>
                        </div>

                        <div class="divide-y divide-gray-100">
                            @foreach($sorted as $att)
                                @php $isPlaying = $playingNowIds->contains($att->player_id); @endphp
                                <div class="flex items-center gap-3 px-1 py-2 {{ $att->has_arrived ? '' : 'text-gray-500' }}">

                                    {{-- Checkbox — standalone, no parent form --}}
                                    <input type="checkbox"
                                        data-player="{{ $att->player_id }}"
                                        class="h-5 w-5 rounded arrival-cb cursor-pointer flex-shrink-0"
                                        {{ $att->has_arrived ? 'checked' : '' }}
                                        aria-label="{{ $att->player->name }} hadir"
                                        onchange="autoSave()">

                                    {{-- Player info --}}
                                    <div class="flex-1 min-w-0 cursor-pointer" onclick="toggleCheckbox({{ $att->player_id }})">
                                        <div class="flex items-center gap-2">
                                            <span class="truncate text-sm font-semibold">{{ $att->player->name }}</span>
                                            <x-grade :grade="$att->player->grade" />
                                            @if($isPlaying)
                                                <span class="shrink-0 rounded bg-court-600 px-2 text-xs font-medium leading-5 text-black">Bermain</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-gray-400 mt-0.5">
                                            {{ $att->player->is_member ? 'Member' : 'Non-member' }}
                                            @if(($playCounts[$att->player_id] ?? 0) > 0)
                                                · <span class="text-court-600 font-medium">{{ $playCounts[$att->player_id] }}x main</span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Delete — its own standalone form, completely separate --}}
                                    <form action="{{ route('sessions.checkout', [$session, $att]) }}" method="POST"
                                        onsubmit="return confirm('Hapus {{ $att->player->name }} dari sesi?')">
                                        @csrf
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button type="submit" class="rounded p-2 text-gray-400 hover:bg-danger-50 hover:text-danger-600 transition-colors flex-shrink-0" title="Hapus dari sesi">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-gray-500 text-center py-8">Belum ada pemain terdaftar.</p>
                    @endif
                </div>
            </div>

            {{-- ═══════════════════════════════════════════════════════════════
                 RECOMMENDATIONS & MATCHES
            ════════════════════════════════════════════════════════════════ --}}
            <div class="panel overflow-hidden">
                <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="panel-title">Pasangan berikutnya</h3>
                    <span class="text-sm text-gray-400">{{ $session->matches->count() }} pertandingan</span>
                </div>
                <div class="p-5 space-y-5">

                    {{-- Action buttons --}}
                    <div class="grid grid-cols-2 gap-3">
                        <form action="{{ route('sessions.generate-pairs', $session) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-court w-full">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                {{ ($session->pending_pairs && count($session->pending_pairs)) ? 'Rekomendasi Lagi' : 'Buat Rekomendasi' }}
                            </button>
                        </form>
                        <button onclick="toggleManualForm()" class="btn btn-line">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Buat Manual
                        </button>
                    </div>

                    @if($arrivedCount < 4)
                        <div class="p-3 bg-warn-50 border border-warn-200 rounded-md text-sm text-warn-800">
                            Butuh minimal 4 pemain yang sudah ditandai hadir untuk membuat rekomendasi.
                            Sekarang: <strong>{{ $arrivedCount }} hadir</strong>.
                        </div>
                    @endif

                    {{-- Manual match form --}}
                    <div id="manualForm" class="hidden border border-gray-200 rounded-md p-4">
                        <h4 class="text-sm font-semibold text-gray-700 mb-4">Buat Pertandingan Manual</h4>
                        <form action="{{ route('sessions.create-match', $session) }}" method="POST">
                            @csrf
                            @php $arrivedAtts = $session->attendances->where('has_arrived', true); @endphp
                            <div class="grid grid-cols-2 gap-4 mb-4">
                                <div>
                                    <p class="mb-2 border-b-4 border-court-500 pb-1 text-sm font-semibold">Tim mint</p>
                                    <select name="team1_player1" required class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md mb-2">
                                        <option value="">Pemain 1...</option>
                                        @foreach($arrivedAtts as $a)<option value="{{ $a->player_id }}">{{ $a->player->name }} ({{ $a->player->grade }})</option>@endforeach
                                    </select>
                                    <select name="team1_player2" required class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md">
                                        <option value="">Pemain 2...</option>
                                        @foreach($arrivedAtts as $a)<option value="{{ $a->player_id }}">{{ $a->player->name }} ({{ $a->player->grade }})</option>@endforeach
                                    </select>
                                </div>
                                <div>
                                    <p class="mb-2 border-b-4 border-gray-900 pb-1 text-sm font-semibold">Tim putih</p>
                                    <select name="team2_player1" required class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md mb-2">
                                        <option value="">Pemain 1...</option>
                                        @foreach($arrivedAtts as $a)<option value="{{ $a->player_id }}">{{ $a->player->name }} ({{ $a->player->grade }})</option>@endforeach
                                    </select>
                                    <select name="team2_player2" required class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md">
                                        <option value="">Pemain 2...</option>
                                        @foreach($arrivedAtts as $a)<option value="{{ $a->player_id }}">{{ $a->player->name }} ({{ $a->player->grade }})</option>@endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-3 mt-4">
                                @if($session->courts_count > 1)
                                    <select name="court_no" required class="px-3 py-2 text-sm border border-gray-300 rounded-md bg-panel">
                                        @for($i=1; $i<=$session->courts_count; $i++)
                                            <option value="{{ $i }}">Lapangan {{ $i }}</option>
                                        @endfor
                                    </select>
                                @else
                                    <input type="hidden" name="court_no" value="1">
                                    <span class="text-sm text-gray-500">Lapangan 1</span>
                                @endif
                                <div class="flex gap-2">
                                    <button type="button" onclick="toggleManualForm()" class="px-4 py-2 border border-gray-300 rounded-md text-sm hover:bg-gray-50">Batal</button>
                                    <button type="submit" class="px-4 py-2 bg-court-600 text-black rounded-md text-sm hover:bg-court-700">Mulai</button>
                                </div>
                            </div>
                        </form>
                    </div>

                    {{-- ── Pending recommendations (from DB, always visible) ── --}}
                    @php $pendingPairs = $session->pending_pairs ?? []; @endphp
                    @if(count($pendingPairs))
                        <div class="border-t border-gray-100 pt-4">
                            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                <h4 class="text-sm font-semibold text-gray-700">
                                    Rekomendasi ({{ count($pendingPairs) }} pasangan)
                                </h4>
                                <div class="flex gap-2">
                                    <form id="selectedForm" action="{{ route('sessions.create-selected-matches', $session) }}" method="POST">
                                        @csrf
                                        <div id="selectedInputs"></div>
                                        <button type="submit" id="createSelectedBtn" disabled
                                            class="btn btn-ink">
                                            Mulai dipilih (<span id="selCount">0</span>)
                                        </button>
                                    </form>
                                    <form action="{{ route('sessions.create-multiple-matches', $session) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-court">Mulai semua</button>
                                    </form>
                                    <form action="{{ route('sessions.clear-pairs', $session) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-danger">Hapus</button>
                                    </form>
                                </div>
                            </div>

                            <div class="space-y-3">
                                @foreach($pendingPairs as $idx => $pair)
                                    @php
                                        // Load player objects from IDs
                                        $pls = collect($pair)->map(fn($id) => \App\Models\Player::find($id))->filter();
                                        $pcs = collect($pair)->map(fn($id) =>
                                            \App\Models\MatchPlayer::where('player_id', $id)
                                                ->whereHas('match', fn($q) => $q->where('session_id', $session->id))
                                                ->count()
                                        );
                                    @endphp
                                    <div class="rounded-md border border-gray-200 p-4" id="pair-card-{{ $idx }}">
                                        <div class="flex items-start gap-3">
                                            <input type="checkbox" class="pair-cb mt-1 w-4 h-4 text-court-600 rounded" data-idx="{{ $idx }}" onchange="updateSelected()">
                                            <div class="flex-1">
                                                {{-- View mode --}}
                                                <div id="view-{{ $idx }}">
                                                    <div class="grid grid-cols-2 gap-2 mb-3">
                                                        @foreach([0 => 1, 1 => 2, 2 => 1, 3 => 2] as $pi => $teamNo)
                                                            @php $pl = $pls->get($pi); @endphp
                                                            @if($pl)
                                                            <div class="flex items-center gap-2">
                                                                <span class="h-4 w-4 shrink-0 rounded-full flex items-center justify-center {{ $teamNo==1 ? 'bg-court-500' : 'bg-gray-900' }}" title="{{ $teamNo==1 ? 'Tim mint' : 'Tim putih' }}"></span>
                                                                <div>
                                                                    <div class="text-sm font-medium text-gray-800">{{ $pl->name }}</div>
                                                                    <div class="text-xs text-gray-500">{{ $pl->grade }} · {{ $pcs->get($pi) }}x</div>
                                                                </div>
                                                            </div>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                    <div class="pt-2 border-t border-gray-100">
                                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                                            <button type="button" onclick="toggleEdit({{ $idx }})" class="text-xs text-court-600 hover:text-gray-800 flex items-center gap-1">
                                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                                Edit
                                                            </button>
                                                            <form action="{{ route('sessions.create-match', $session) }}" method="POST" class="flex flex-wrap items-center gap-2">
                                                                @csrf
                                                                <input type="hidden" name="pair_index" value="{{ $idx }}">
                                                                <input type="hidden" name="team1_player1" value="{{ $pair[0] ?? '' }}">
                                                                <input type="hidden" name="team1_player2" value="{{ $pair[2] ?? '' }}">
                                                                <input type="hidden" name="team2_player1" value="{{ $pair[1] ?? '' }}">
                                                                <input type="hidden" name="team2_player2" value="{{ $pair[3] ?? '' }}">
                                                                @if($session->courts_count > 1)
                                                                    <select name="court_no" class="px-2 py-1.5 text-xs border border-gray-200 rounded-lg bg-panel">
                                                                        @for($i=1; $i<=$session->courts_count; $i++)
                                                                            <option value="{{ $i }}">Lapangan {{ $i }}</option>
                                                                        @endfor
                                                                    </select>
                                                                @else
                                                                    <input type="hidden" name="court_no" value="1">
                                                                    <span class="text-xs text-gray-400">Lapangan 1</span>
                                                                @endif
                                                                <button type="submit" class="btn btn-ink">Mulai</button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>

                                                {{-- Edit mode --}}
                                                <div id="edit-{{ $idx }}" class="hidden">
                                                    <form action="{{ route('sessions.create-match', $session) }}" method="POST">
                                                        @csrf
                                                        <input type="hidden" name="pair_index" value="{{ $idx }}">
                                                        @php $arrivedAtts2 = $session->attendances->where('has_arrived', true); @endphp
                                                        <div class="grid grid-cols-2 gap-3 mb-3">
                                                            <div>
                                                                <p class="mb-1 border-b-4 border-court-500 text-sm font-semibold">Tim mint</p>
                                                                <select name="team1_player1" class="w-full px-2 py-1.5 text-xs border border-gray-300 rounded-lg mb-1">
                                                                    @foreach($arrivedAtts2 as $a)<option value="{{ $a->player_id }}" {{ $a->player_id==($pair[0]??0)?'selected':'' }}>{{ $a->player->name }}</option>@endforeach
                                                                </select>
                                                                <select name="team1_player2" class="w-full px-2 py-1.5 text-xs border border-gray-300 rounded-lg">
                                                                    @foreach($arrivedAtts2 as $a)<option value="{{ $a->player_id }}" {{ $a->player_id==($pair[2]??0)?'selected':'' }}>{{ $a->player->name }}</option>@endforeach
                                                                </select>
                                                            </div>
                                                            <div>
                                                                <p class="mb-1 border-b-4 border-gray-900 text-sm font-semibold">Tim putih</p>
                                                                <select name="team2_player1" class="w-full px-2 py-1.5 text-xs border border-gray-300 rounded-lg mb-1">
                                                                    @foreach($arrivedAtts2 as $a)<option value="{{ $a->player_id }}" {{ $a->player_id==($pair[1]??0)?'selected':'' }}>{{ $a->player->name }}</option>@endforeach
                                                                </select>
                                                                <select name="team2_player2" class="w-full px-2 py-1.5 text-xs border border-gray-300 rounded-lg">
                                                                    @foreach($arrivedAtts2 as $a)<option value="{{ $a->player_id }}" {{ $a->player_id==($pair[3]??0)?'selected':'' }}>{{ $a->player->name }}</option>@endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-gray-100">
                                                            <button type="button" onclick="toggleEdit({{ $idx }})" class="text-xs text-gray-500 hover:text-gray-700">Batal</button>
                                                            <div class="flex flex-wrap items-center gap-2">
                                                                @if($session->courts_count > 1)
                                                                    <select name="court_no" class="px-2 py-1.5 text-xs border border-gray-200 rounded-lg bg-panel">
                                                                        @for($i=1;$i<=$session->courts_count;$i++)
                                                                            <option value="{{ $i }}">Lapangan {{ $i }}</option>
                                                                        @endfor
                                                                    </select>
                                                                @else
                                                                    <input type="hidden" name="court_no" value="1">
                                                                @endif
                                                                <button type="submit" class="btn btn-ink">Mulai</button>
                                                            </div>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Finished matches --}}
                    @php $finished = $session->matches->where('status', 'completed')->sortByDesc('started_at'); @endphp
                    @if($finished->count())
                        <div class="border-t border-gray-100 pt-4">
                            <h4 class="text-sm font-semibold text-gray-700">Selesai ({{ $finished->count() }})</h4>
                            <ul class="divide-y divide-gray-100">
                                @foreach($finished as $match)
                                    <li class="flex items-center gap-2">
                                        <x-score-line :match="$match" class="min-w-0 flex-1" />
                                        <button type="submit" form="delete-match-{{ $match->id }}" class="rounded p-2 text-gray-400 hover:bg-danger-50 hover:text-danger-600" aria-label="Hapus pertandingan">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                </div>
            </div>
            </div>
        </div>
    </div>

<script>
function toggleAddPlayer() { document.getElementById('addPlayerPanel').classList.toggle('hidden'); }

// Click on player name/info row toggles its checkbox
function toggleCheckbox(playerId) {
    const cb = document.querySelector('.arrival-cb[data-player="' + playerId + '"]');
    if (cb) { cb.checked = !cb.checked; autoSave(); }
}
function toggleManualForm() { document.getElementById('manualForm').classList.toggle('hidden'); }
function toggleEdit(i) {
    document.getElementById('view-'+i).classList.toggle('hidden');
    document.getElementById('edit-'+i).classList.toggle('hidden');
}

// Auto-save arrivals — build hidden inputs from checkboxes, then submit the hidden form
let saveTimer;
function autoSave() {
    clearTimeout(saveTimer);
    saveTimer = setTimeout(() => {
        const container = document.getElementById('arrivalInputs');
        container.innerHTML = '';
        document.querySelectorAll('.arrival-cb:checked').forEach(cb => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'arrived_ids[]';
            inp.value = cb.dataset.player;
            container.appendChild(inp);
        });
        document.getElementById('arrivalForm').submit();
    }, 800);
}

function checkAll(state) {
    document.querySelectorAll('.arrival-cb').forEach(c => c.checked = state);
    autoSave();
}

// Multi-select for recommendations
function updateSelected() {
    const cbs = document.querySelectorAll('.pair-cb:checked');
    const count = cbs.length;
    document.getElementById('selCount').textContent = count;
    const btn = document.getElementById('createSelectedBtn');
    if (btn) btn.disabled = count === 0;

    const container = document.getElementById('selectedInputs');
    container.innerHTML = '';
    cbs.forEach(cb => {
        const inp = document.createElement('input');
        inp.type = 'hidden'; inp.name = 'selected_pairs[]'; inp.value = cb.dataset.idx;
        container.appendChild(inp);
    });
}

// Enter key submits selected pairs
document.addEventListener('keydown', e => {
    if (e.key === 'Enter' && document.querySelectorAll('.pair-cb:checked').length > 0) {
        const btn = document.getElementById('createSelectedBtn');
        if (btn && !btn.disabled) { e.preventDefault(); btn.closest('form').submit(); }
    }
});
</script>
</x-app-layout>
