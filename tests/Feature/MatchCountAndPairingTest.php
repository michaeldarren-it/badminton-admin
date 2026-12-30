<?php

namespace Tests\Feature;

use App\Models\GameMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Session;
use App\Models\SessionAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchCountAndPairingTest extends TestCase
{
    use RefreshDatabase;

    private Session $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        $this->session = Session::create(['session_date' => '2026-01-10', 'courts_count' => 2]);
    }

    /** @return int[] player ids, one per grade */
    private function checkIn(string $grades): array
    {
        return array_map(function ($grade) {
            $player = Player::create(['name' => "Player {$grade}", 'grade' => $grade]);
            SessionAttendance::create([
                'session_id' => $this->session->id,
                'player_id' => $player->id,
                'checked_in_at' => '2026-01-10 18:00:00',
                'has_arrived' => true,
            ]);
            return $player->id;
        }, str_split($grades));
    }

    private function startMatch(array $playerIds): GameMatch
    {
        $match = GameMatch::create(['session_id' => $this->session->id, 'started_at' => now(), 'status' => 'ongoing']);
        foreach ($playerIds as $i => $id) {
            MatchPlayer::create(['match_id' => $match->id, 'player_id' => $id, 'team_no' => intdiv($i, 2) + 1]);
        }
        return $match;
    }

    private function play(array $playerIds): GameMatch
    {
        $match = $this->startMatch($playerIds);
        $this->post(route('matches.update-score', $match), ['team1_score' => 21, 'team2_score' => 15])
            ->assertSessionHasNoErrors();
        return $match;
    }

    private function attendance(int $playerId): SessionAttendance
    {
        return SessionAttendance::where('session_id', $this->session->id)->where('player_id', $playerId)->sole();
    }

    private function recommend(): array
    {
        $this->post(route('sessions.generate-pairs', $this->session))->assertRedirect(route('sessions.show', $this->session));
        return $this->session->refresh()->pending_pairs;
    }

    public function test_editing_a_finished_match_does_not_count_it_again(): void
    {
        $ids = $this->checkIn('ABCD');
        $match = $this->play($ids);
        $endedAt = $match->refresh()->ended_at;

        $this->travel(10)->minutes();
        $this->put(route('matches.update', $match), ['team1_score' => 10, 'team2_score' => 21]);
        $this->post(route('matches.end', $match), ['team1_score' => 10, 'team2_score' => 21]);
        $this->post(route('matches.complete', $match));

        $this->assertSame(2, $match->refresh()->winner_team);
        $this->assertEquals($endedAt, $match->ended_at);
        foreach ($ids as $id) {
            $this->assertSame(1, $this->attendance($id)->played_count);
            $this->assertEquals($endedAt, $this->attendance($id)->last_played_at);
        }
    }

    public function test_entering_a_score_on_the_edit_page_finishes_the_match(): void
    {
        $ids = $this->checkIn('ABCD');
        $match = $this->startMatch($ids);

        $this->put(route('matches.update', $match), ['team1_score' => 21, 'team2_score' => 9]);

        $this->assertSame('completed', $match->refresh()->status);
        $this->assertSame(1, $this->attendance($ids[0])->played_count);
    }

    public function test_deleting_a_match_only_uncounts_it_if_it_was_finished(): void
    {
        $ids = $this->checkIn('ABCD');
        $first = $this->play($ids);
        $firstEndedAt = $first->refresh()->ended_at;
        $this->travel(10)->minutes();

        $this->delete(route('matches.destroy', $this->startMatch($ids)));
        $this->assertSame(1, $this->attendance($ids[0])->played_count);

        $second = $this->play($ids);
        $this->assertSame(2, $this->attendance($ids[0])->played_count);
        $this->delete(route('matches.destroy', $second));
        $this->assertSame(1, $this->attendance($ids[0])->played_count);
        $this->assertEquals($firstEndedAt, $this->attendance($ids[0])->last_played_at);
    }

    public function test_players_with_fewest_matches_go_first_even_if_less_balanced(): void
    {
        $played = $this->checkIn('BBBB');
        $this->play($played);
        $waiting = $this->checkIn('ADDD');

        $pairs = $this->recommend();

        $this->assertCount(2, $pairs);
        $this->assertEqualsCanonicalizing($waiting, $pairs[0]);
        $this->assertEqualsCanonicalizing($played, $pairs[1]);
    }

    public function test_longest_wait_goes_first_when_match_counts_are_equal(): void
    {
        $recent = $this->checkIn('BBBB');
        $longest = $this->checkIn('ADDD');
        $this->play($longest);
        $this->travel(10)->minutes();
        $this->play($recent);

        $this->assertEqualsCanonicalizing($longest, $this->recommend()[0]);
    }

    public function test_grade_balance_decides_between_tied_players_and_teams(): void
    {
        $this->checkIn('AAADDBC');

        $pair = $this->recommend()[0];

        $strength = fn ($id) => ['A' => 4, 'B' => 3, 'C' => 2, 'D' => 1][Player::find($id)->grade];
        // Saved as team 1, team 2, team 1, team 2
        $this->assertSame($strength($pair[0]) + $strength($pair[2]), $strength($pair[1]) + $strength($pair[3]));
        $this->assertCount(4, array_unique($pair));
    }

    public function test_recommending_again_rotates_in_equally_played_players(): void
    {
        $ids = $this->checkIn('BBBBBB');

        $first = $this->recommend()[0];
        $second = $this->recommend()[0];

        $this->assertEmpty(array_diff(array_diff($ids, $first), $second));
    }
}
