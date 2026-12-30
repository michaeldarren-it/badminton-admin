<?php

namespace App\Http\Controllers;

use App\Models\Session;
use App\Models\SessionAttendance;
use App\Models\Player;
use App\Models\GameMatch;
use App\Models\MatchPlayer;
use App\Models\FinancialTransaction;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;

class SessionController extends Controller
{
    public function index(): View
    {
        $sessions = Session::with('attendances.player')
            ->orderBy('session_date', 'desc')
            ->paginate(10);
        return view('sessions.index', compact('sessions'));
    }

    public function create(): View
    {
        $players = Player::where('is_active', true)
            ->orderBy('grade')->orderBy('name')->get();
        return view('sessions.create', compact('players'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'session_date'   => 'required|date',
            'location'       => 'required|string|max:255',
            'courts_count'   => 'required|integer|min:1',
            'scoring_target' => 'nullable|integer|min:1',
            'per_visit_fee'  => 'required|integer|min:0',
            'notes'          => 'nullable|string',
            'player_ids'     => 'nullable|array',
            'player_ids.*'   => 'exists:players,id',
        ]);

        $session = Session::create([
            'session_date'   => $request->session_date,
            'location'       => $request->location,
            'courts_count'   => $request->courts_count,
            'scoring_target' => $request->scoring_target ?? 21,
            'per_visit_fee'  => $request->per_visit_fee,
            'notes'          => $request->notes,
        ]);

        // Register all selected players — has_arrived = false by default
        if ($request->has('player_ids')) {
            foreach ($request->player_ids as $playerId) {
                $player = Player::findOrFail($playerId);
                SessionAttendance::create([
                    'session_id'              => $session->id,
                    'player_id'               => $playerId,
                    'checked_in_at'           => now(),
                    'has_arrived'             => false,
                    'played_count'            => 0,
                    'per_visit_fee_amount'    => $player->is_member ? 0 : $session->per_visit_fee,
                    'per_visit_payment_status'=> $player->is_member ? 'paid' : 'unpaid',
                ]);
            }
        }

        return redirect()->route('sessions.show', $session)
            ->with('success', 'Sesi berhasil dibuat. Tandai pemain yang sudah datang!');
    }

    public function show(Session $session): View
    {
        $session->load(['attendances.player', 'matches.matchPlayers.player']);
        $players = Player::where('is_active', true)->orderBy('grade')->orderBy('name')->get();
        return view('sessions.show', compact('session', 'players'));
    }

    public function edit(Session $session): View
    {
        return view('sessions.edit', compact('session'));
    }

    public function update(Request $request, Session $session): RedirectResponse
    {
        $request->validate([
            'session_date'   => 'required|date',
            'location'       => 'required|string|max:255',
            'courts_count'   => 'required|integer|min:1',
            'scoring_target' => 'nullable|integer|min:1',
            'per_visit_fee'  => 'required|integer|min:0',
            'notes'          => 'nullable|string',
        ]);

        $session->update([
            'session_date'   => $request->session_date,
            'location'       => $request->location,
            'courts_count'   => $request->courts_count,
            'scoring_target' => $request->scoring_target ?? 21,
            'per_visit_fee'  => $request->per_visit_fee,
            'notes'          => $request->notes,
        ]);

        return redirect()->route('sessions.show', $session)
            ->with('success', 'Sesi berhasil diperbarui.');
    }

    public function destroy(Session $session): RedirectResponse
    {
        $session->delete();
        return redirect()->route('sessions.index')->with('success', 'Sesi berhasil dihapus.');
    }

    // ── Arrival toggle ─────────────────────────────────────────────────────────

    public function toggleArrival(Request $request, Session $session): RedirectResponse
    {
        $request->validate(['player_id' => 'required|exists:players,id']);

        $attendance = SessionAttendance::where('session_id', $session->id)
            ->where('player_id', $request->player_id)
            ->firstOrFail();

        $attendance->update(['has_arrived' => !$attendance->has_arrived]);

        return redirect()->route('sessions.show', $session);
    }

    // Bulk-save arrival status from the checklist form
    public function saveArrivals(Request $request, Session $session): RedirectResponse
    {
        $arrivedIds = $request->input('arrived_ids', []);

        foreach ($session->attendances as $att) {
            $att->update(['has_arrived' => in_array($att->player_id, $arrivedIds)]);
        }

        return redirect()->route('sessions.show', $session)
            ->with('success', 'Status kehadiran berhasil disimpan.');
    }

    // ── Check-in helpers ───────────────────────────────────────────────────────

    public function checkInPlayer(Request $request, Session $session): RedirectResponse
    {
        $request->validate(['player_id' => 'required|exists:players,id']);
        $player = Player::findOrFail($request->player_id);

        SessionAttendance::updateOrCreate(
            ['session_id' => $session->id, 'player_id' => $player->id],
            [
                'checked_in_at'           => now(),
                'has_arrived'             => true,
                'played_count'            => 0,
                'per_visit_fee_amount'    => $player->is_member ? 0 : $session->per_visit_fee,
                'per_visit_payment_status'=> $player->is_member ? 'paid' : 'unpaid',
            ]
        );

        return redirect()->route('sessions.show', $session)
            ->with('success', "{$player->name} berhasil check-in.");
    }

    public function checkout(Session $session, SessionAttendance $attendance): RedirectResponse
    {
        if ($attendance->session_id !== $session->id) abort(404);
        $attendance->delete();
        return redirect()->route('sessions.show', $session)
            ->with('success', 'Pemain berhasil dihapus dari sesi.');
    }

    // ── Pair recommendations ───────────────────────────────────────────────────

    public function generatePairs(Request $request, Session $session): RedirectResponse
    {
        $session->load('matches.matchPlayers');

        // Only arrived players are eligible
        $playingPlayerIds = MatchPlayer::whereHas('match', fn($q) =>
            $q->where('session_id', $session->id)->where('status', 'ongoing')
        )->pluck('player_id')->unique()->toArray();

        $attendances = SessionAttendance::with('player')
            ->where('session_id', $session->id)
            ->where('has_arrived', true)               // ← only arrived
            ->whereNotIn('player_id', $playingPlayerIds)
            ->whereHas('player', fn($q) => $q->where('is_active', true))
            ->get();

        if ($attendances->count() < 4) {
            $arrivedCount  = SessionAttendance::where('session_id', $session->id)->where('has_arrived', true)->count();
            $playingCount  = count($playingPlayerIds);
            $available     = $arrivedCount - $playingCount;
            return redirect()->route('sessions.show', $session)
                ->with('error', "Butuh minimal 4 pemain tersedia. Sekarang ada {$available} pemain (sudah datang & tidak sedang bermain).");
        }

        // Players already in pending pairs are queued — others with the same play count go first
        $alreadyQueuedIds = collect($session->pending_pairs ?? [])->flatten()->unique()->toArray();

        $newPairs = $this->createBalancedPairs($attendances, $session->id, $alreadyQueuedIds);

        // Replace pending pairs entirely (not append) so "rekomendasi lagi" gives fresh set
        $serialized = array_map(fn($pair) => array_map(fn($att) => $att->player_id, $pair), $newPairs);
        $session->update(['pending_pairs' => $serialized]);

        return redirect()->route('sessions.show', $session)
            ->with('success', 'Rekomendasi berhasil dibuat.');
    }

    public function createMatch(Request $request, Session $session): RedirectResponse
    {
        $request->validate([
            'team1_player1' => 'required|exists:players,id',
            'team1_player2' => 'required|exists:players,id|different:team1_player1',
            'team2_player1' => 'required|exists:players,id|different:team1_player1,team1_player2',
            'team2_player2' => 'required|exists:players,id|different:team1_player1,team1_player2,team2_player1',
            'court_no'      => 'required|integer|min:1',
            'pair_index'    => 'nullable|integer',
        ]);

        $playerIds = [$request->team1_player1, $request->team1_player2, $request->team2_player1, $request->team2_player2];
        foreach ($playerIds as $pid) {
            if (!SessionAttendance::where('session_id', $session->id)->where('player_id', $pid)->exists()) {
                return redirect()->route('sessions.show', $session)
                    ->with('error', 'Semua pemain harus terdaftar di sesi ini.');
            }
        }

        $match = GameMatch::create([
            'session_id' => $session->id,
            'court_no'   => $request->court_no,
            'started_at' => now(),
            'status'     => 'ongoing',
        ]);
        MatchPlayer::create(['match_id' => $match->id, 'player_id' => $request->team1_player1, 'team_no' => 1, 'position_no' => 1]);
        MatchPlayer::create(['match_id' => $match->id, 'player_id' => $request->team1_player2, 'team_no' => 1, 'position_no' => 2]);
        MatchPlayer::create(['match_id' => $match->id, 'player_id' => $request->team2_player1, 'team_no' => 2, 'position_no' => 1]);
        MatchPlayer::create(['match_id' => $match->id, 'player_id' => $request->team2_player2, 'team_no' => 2, 'position_no' => 2]);

        // Remove this pair from pending_pairs if index provided
        if ($request->has('pair_index')) {
            $pairs = $session->pending_pairs ?? [];
            array_splice($pairs, (int)$request->pair_index, 1);
            $session->update(['pending_pairs' => $pairs]);
        }

        return redirect()->route('sessions.show', $session)->with('success', 'Pertandingan berhasil dimulai.');
    }

    public function createMultipleMatches(Request $request, Session $session): RedirectResponse
    {
        $pairs = $session->pending_pairs ?? [];
        if (empty($pairs)) {
            return redirect()->route('sessions.show', $session)->with('error', 'Tidak ada rekomendasi.');
        }

        $created = 0;
        foreach ($pairs as $index => $pair) {
            $courtNo = ($index % $session->courts_count) + 1;
            [$p1,$p2,$p3,$p4] = $pair;
            $match = GameMatch::create(['session_id' => $session->id, 'court_no' => $courtNo, 'started_at' => now(), 'status' => 'ongoing']);
            MatchPlayer::create(['match_id' => $match->id, 'player_id' => $p1, 'team_no' => 1, 'position_no' => 1]);
            MatchPlayer::create(['match_id' => $match->id, 'player_id' => $p2, 'team_no' => 2, 'position_no' => 1]);
            MatchPlayer::create(['match_id' => $match->id, 'player_id' => $p3, 'team_no' => 1, 'position_no' => 2]);
            MatchPlayer::create(['match_id' => $match->id, 'player_id' => $p4, 'team_no' => 2, 'position_no' => 2]);
            $created++;
        }
        $session->update(['pending_pairs' => []]);
        return redirect()->route('sessions.show', $session)->with('success', "{$created} pertandingan berhasil dibuat.");
    }

    public function createSelectedMatches(Request $request, Session $session): RedirectResponse
    {
        $request->validate(['selected_pairs' => 'required|array', 'selected_pairs.*' => 'integer|min:0']);

        $allPairs = $session->pending_pairs ?? [];
        $selected = $request->selected_pairs;
        $created  = 0;

        foreach ($selected as $idx => $pairIndex) {
            if (!isset($allPairs[$pairIndex])) continue;
            $pair    = $allPairs[$pairIndex];
            $courtNo = ($idx % $session->courts_count) + 1;
            [$p1,$p2,$p3,$p4] = $pair;
            $match = GameMatch::create(['session_id' => $session->id, 'court_no' => $courtNo, 'started_at' => now(), 'status' => 'ongoing']);
            MatchPlayer::create(['match_id' => $match->id, 'player_id' => $p1, 'team_no' => 1, 'position_no' => 1]);
            MatchPlayer::create(['match_id' => $match->id, 'player_id' => $p2, 'team_no' => 2, 'position_no' => 1]);
            MatchPlayer::create(['match_id' => $match->id, 'player_id' => $p3, 'team_no' => 1, 'position_no' => 2]);
            MatchPlayer::create(['match_id' => $match->id, 'player_id' => $p4, 'team_no' => 2, 'position_no' => 2]);
            $created++;
        }

        foreach (array_reverse($selected) as $pairIndex) {
            if (isset($allPairs[$pairIndex])) array_splice($allPairs, $pairIndex, 1);
        }
        $session->update(['pending_pairs' => array_values($allPairs)]);

        return redirect()->route('sessions.show', $session)->with('success', "{$created} pertandingan berhasil dibuat.");
    }

    public function clearPairs(Session $session): RedirectResponse
    {
        $session->update(['pending_pairs' => []]);
        return redirect()->route('sessions.show', $session)->with('success', 'Rekomendasi dihapus.');
    }

    // ── Algorithm ──────────────────────────────────────────────────────────────

    /**
     * Fairness decides who plays, grade balance decides the teams (docs/PAIRING.md).
     * Queue order: fewest matches, not already recommended, longest wait.
     * Grade balance picks between players who are tied in that order.
     */
    private function createBalancedPairs($attendances, $sessionId, array $queuedIds = []): array
    {
        $gradeStrength = ['A' => 4, 'B' => 3, 'C' => 2, 'D' => 1];

        $pool = $attendances->map(function ($att) use ($sessionId, $gradeStrength, $queuedIds) {
            $playCount = MatchPlayer::where('player_id', $att->player_id)
                ->whereHas('match', fn($q) => $q->where('session_id', $sessionId))
                ->count();
            return [
                'attendance'     => $att,
                // Never played (no last_played_at) counts as the longest wait
                'priority'       => [
                    $playCount,
                    in_array($att->player_id, $queuedIds) ? 1 : 0,
                    $att->last_played_at?->getTimestamp() ?? 0,
                ],
                'grade_strength' => $gradeStrength[$att->player->grade] ?? 2,
            ];
        })->all();

        // Exact ties keep check-in order
        usort($pool, fn($a, $b) =>
            [$a['priority'], $a['attendance']->checked_in_at, $a['attendance']->id]
            <=> [$b['priority'], $b['attendance']->checked_in_at, $b['attendance']->id]
        );

        $pairs    = [];
        $maxPairs = min(4, intdiv(count($pool), 4));

        for ($p = 0; $p < $maxPairs; $p++) {
            // Everyone ahead of the 4th player's priority must play; the remaining
            // spots go to whichever players tied at that priority balance best.
            $cutoff = $pool[3]['priority'];
            $must   = array_filter($pool, fn($pl) => $pl['priority'] < $cutoff);
            $tied   = array_filter($pool, fn($pl) => $pl['priority'] === $cutoff);
            $tied   = array_slice($tied, 0, 16, true); // cap the number of combinations

            $best = null;
            foreach ($this->combinations(array_keys($tied), 4 - count($must)) as $picked) {
                $indices = array_merge(array_keys($must), $picked);
                $split   = $this->bestSplit(array_map(fn($i) => $pool[$i], $indices));
                if ($best === null || $split['diff'] < $best['diff']) {
                    $best = $split + ['indices' => $indices];
                }
            }

            [$t1, $t2] = $best['teams'];
            $pairs[] = [
                $t1[0]['attendance'],
                $t2[0]['attendance'],
                $t1[1]['attendance'],
                $t2[1]['attendance'],
            ];

            $pool = array_values(array_diff_key($pool, array_flip($best['indices'])));
        }

        return $pairs;
    }

    /** Split 4 players into the two teams with the smallest grade difference. */
    private function bestSplit(array $g): array
    {
        $best = null;
        foreach ([[0, 1, 2, 3], [0, 2, 1, 3], [0, 3, 1, 2]] as [$a, $b, $c, $d]) {
            $diff = abs(
                $g[$a]['grade_strength'] + $g[$b]['grade_strength']
                - $g[$c]['grade_strength'] - $g[$d]['grade_strength']
            );
            if ($best === null || $diff < $best['diff']) {
                $best = ['diff' => $diff, 'teams' => [[$g[$a], $g[$b]], [$g[$c], $g[$d]]]];
            }
        }
        return $best;
    }

    /** All ways to choose $size items, keeping their order. */
    private function combinations(array $items, int $size): array
    {
        if ($size === 0) return [[]];

        $result = [];
        foreach ($items as $i => $item) {
            foreach ($this->combinations(array_slice($items, $i + 1), $size - 1) as $rest) {
                $result[] = [$item, ...$rest];
            }
        }
        return $result;
    }
}
