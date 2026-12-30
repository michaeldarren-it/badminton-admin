<?php

namespace App\Http\Controllers;

use App\Models\GameMatch;
use App\Models\MatchPlayer;
use App\Models\SessionAttendance;
use App\Models\Session;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MatchController extends Controller
{
    public function index(Request $request): View
    {
        $matches = GameMatch::with(['session', 'matchPlayers.player'])
            ->when($request->search, fn ($q, $name) => $q->whereHas('matchPlayers.player', fn ($p) => $p->where('name', 'like', "%{$name}%")))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->query('session'), fn ($q, $id) => $q->where('session_id', $id))
            ->orderBy('started_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('matches.index', compact('matches'));
    }

    public function show(GameMatch $match): View
    {
        $match->load(['session', 'matchPlayers.player']);

        $team1Players = $match->matchPlayers->where('team_no', 1);
        $team2Players = $match->matchPlayers->where('team_no', 2);

        return view('matches.show', compact('match', 'team1Players', 'team2Players'));
    }

    public function edit(GameMatch $match): View
    {
        $match->load(['session', 'matchPlayers.player']);

        $team1Players = $match->matchPlayers->where('team_no', 1);
        $team2Players = $match->matchPlayers->where('team_no', 2);

        return view('matches.edit', compact('match', 'team1Players', 'team2Players'));
    }

    public function update(Request $request, GameMatch $match): RedirectResponse
    {
        $request->validate([
            // FIX #4: scores are optional — nullable
            'team1_score' => 'nullable|integer|min:0',
            'team2_score' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
        ]);

        $winnerTeam = null;
        $t1 = $request->filled("team1_score") ? (int)$request->team1_score : 0;
        $t2 = $request->filled("team2_score") ? (int)$request->team2_score : 0;
        if ($t1 !== null && $t2 !== null) {
            if ($t1 > $t2) $winnerTeam = 1;
            elseif ($t2 > $t1) $winnerTeam = 2;
        }

        $this->finishMatch($match, [
            'team1_score' => $t1,
            'team2_score' => $t2,
            'winner_team' => $winnerTeam,
            'notes' => $request->notes,
        ]);

        return redirect()->route('matches.show', $match)
            ->with('success', 'Pertandingan selesai.');
    }

    public function destroy(GameMatch $match): RedirectResponse
    {
        $session = $match->session;

        DB::transaction(function () use ($match) {
            $match = GameMatch::whereKey($match->id)->lockForUpdate()->firstOrFail();
            $wasCounted = $match->ended_at !== null;
            $playerIds = $match->matchPlayers()->pluck('player_id');

            $match->delete();

            // Only finished matches were added to played_count
            if ($wasCounted) {
                $this->removeFromPlayCounts($match, $playerIds);
            }
        });

        return redirect()->route('sessions.show', $session)
            ->with('success', 'Pertandingan berhasil dihapus.');
    }

    /**
     * FIX #4: Score is optional. Completing without score just marks match done.
     */
    public function updateScore(Request $request, GameMatch $match): RedirectResponse
    {
        $request->validate([
            'team1_score' => 'nullable|integer|min:0|max:100',
            'team2_score' => 'nullable|integer|min:0|max:100',
        ]);

        $t1 = $request->filled("team1_score") ? (int)$request->team1_score : 0;
        $t2 = $request->filled("team2_score") ? (int)$request->team2_score : 0;
        $winnerTeam = null;

        if ($t1 !== null && $t2 !== null) {
            if ($t1 > $t2) $winnerTeam = 1;
            elseif ($t2 > $t1) $winnerTeam = 2;
        }

        $this->finishMatch($match, [
            'team1_score' => $t1,
            'team2_score' => $t2,
            'winner_team' => $winnerTeam,
        ]);

        return redirect()->route('sessions.show', $match->session)
            ->with('success', 'Pertandingan selesai.')
            ->with('pairs', session('pairs', []));
    }

    public function complete(Request $request, GameMatch $match): RedirectResponse
    {
        $winnerTeam = null;
        if ($match->team1_score !== null && $match->team2_score !== null) {
            if ($match->team1_score > $match->team2_score) $winnerTeam = 1;
            elseif ($match->team2_score > $match->team1_score) $winnerTeam = 2;
        }

        $this->finishMatch($match, [
            'winner_team' => $winnerTeam,
        ]);

        return redirect()->route('sessions.show', $match->session)
            ->with('success', 'Pertandingan selesai.')
            ->with('pairs', session('pairs', []));
    }

    public function endMatch(Request $request, GameMatch $match): RedirectResponse
    {
        $request->validate([
            'team1_score' => 'nullable|integer|min:0',
            'team2_score' => 'nullable|integer|min:0',
        ]);

        $t1 = $request->filled("team1_score") ? (int)$request->team1_score : 0;
        $t2 = $request->filled("team2_score") ? (int)$request->team2_score : 0;
        $winnerTeam = null;
        if ($t1 !== null && $t2 !== null) {
            if ($t1 > $t2) $winnerTeam = 1;
            elseif ($t2 > $t1) $winnerTeam = 2;
        }

        $this->finishMatch($match, [
            'team1_score' => $t1,
            'team2_score' => $t2,
            'winner_team' => $winnerTeam,
        ]);

        return redirect()->route('matches.show', $match)
            ->with('success', 'Pertandingan selesai.');
    }

    /**
     * Save the result and mark the match completed. Players are counted only the
     * first time a match ends (ended_at is still empty), so later edits don't recount.
     */
    private function finishMatch(GameMatch $match, array $result): void
    {
        DB::transaction(function () use ($match, $result) {
            $locked = GameMatch::whereKey($match->id)->lockForUpdate()->firstOrFail();
            $firstFinish = $locked->ended_at === null;
            $endedAt = $locked->ended_at ?? now();

            $locked->update($result + ['status' => 'completed', 'ended_at' => $endedAt]);

            if ($firstFinish) {
                SessionAttendance::where('session_id', $locked->session_id)
                    ->whereIn('player_id', $locked->matchPlayers()->pluck('player_id'))
                    ->increment('played_count', 1, ['last_played_at' => $endedAt]);
            }
        });
    }

    private function removeFromPlayCounts(GameMatch $match, Collection $playerIds): void
    {
        $attendances = SessionAttendance::where('session_id', $match->session_id)
            ->whereIn('player_id', $playerIds)
            ->get();

        foreach ($attendances as $attendance) {
            $attendance->update([
                'played_count' => max(0, $attendance->played_count - 1),
                'last_played_at' => GameMatch::where('session_id', $match->session_id)
                    ->whereHas('matchPlayers', fn ($q) => $q->where('player_id', $attendance->player_id))
                    ->max('ended_at'),
            ]);
        }
    }
}
