<?php

namespace Tests\Feature;

use App\Models\GameMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Session;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageMessagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_success_message_survives_the_redirect(): void
    {
        $this->actingAs(User::factory()->create());
        $session = Session::create(['session_date' => '2026-01-10', 'courts_count' => 1, 'location' => 'GOR']);
        $match = GameMatch::create(['session_id' => $session->id, 'court_no' => 1, 'started_at' => now(), 'status' => 'ongoing']);

        $this->followingRedirects()
            ->post(route('matches.update-score', $match), ['team1_score' => 21, 'team2_score' => 15])
            ->assertOk()
            ->assertSee('Pertandingan selesai.');
    }

    public function test_profile_password_form_posts_to_the_profile_route(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/profile')
            ->assertSee('action="'.url('/password').'"', false);
    }

    public function test_match_list_filters_by_player_name_and_status(): void
    {
        $this->actingAs(User::factory()->create());
        $session = Session::create(['session_date' => '2026-01-10', 'courts_count' => 1, 'location' => 'GOR']);
        foreach (['Ayu' => 'ongoing', 'Budi' => 'completed'] as $name => $status) {
            $match = GameMatch::create(['session_id' => $session->id, 'court_no' => 1, 'started_at' => now(), 'status' => $status]);
            MatchPlayer::create(['match_id' => $match->id, 'player_id' => Player::create(['name' => $name, 'grade' => 'A'])->id, 'team_no' => 1]);
        }

        $this->get('/matches?search=Ayu')->assertSee('Ayu')->assertDontSee('Budi');
        $this->get('/matches?status=completed')->assertSee('Budi')->assertDontSee('Ayu');
    }
}
