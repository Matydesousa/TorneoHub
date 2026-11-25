<?php

namespace Tests\Feature;

use App\Models\Discipline;
use App\Models\GeneralStanding;
use App\Models\GlobalSetting;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FixtureAndStandingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_round_robin_generator_handles_even_and_odd_teams_and_only_closed_disciplines_impact_general_table(): void
    {
        GlobalSetting::set('general_points_scheme', '100,75,50,25,10');
        $admin = User::factory()->create(['role' => 'admin']);
        $teams = Team::factory()->count(5)->create();

        $football = Discipline::factory()->create([
            'name' => 'Fútbol',
            'slug' => 'futbol',
            'competition_mode' => 'points_match',
            'scoring_rules' => ['points_win' => 3, 'points_draw' => 1, 'points_loss' => 0, 'has_final' => false, 'has_third_place' => false],
        ]);

        // Odd count (5 teams) -> 10 qualifying matches total.
        $this->actingAs($admin)->post(route('matches.generate', $football))->assertRedirect();
        $this->assertSame(10, $football->matches()->where('stage', 'qualifying')->count());

        foreach ($football->matches()->get() as $match) {
            $this->patch(route('matches.update', $match), [
                'status' => 'completed',
                'home_score' => $match->home_team_id === $teams[0]->id ? 3 : 1,
                'away_score' => $match->away_team_id === $teams[0]->id ? 3 : 0,
            ])->assertRedirect()->assertSessionHasNoErrors();
        }

        // Open discipline must NOT contribute points to GeneralStanding.
        $this->assertSame(0, (int) GeneralStanding::where('team_id', $teams[0]->id)->firstOrFail()->total_points);

        // Finalizing discipline updates GeneralStanding!
        $this->post(route('admin.disciplines.toggle-status', $football))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('closed', $football->fresh()->status);
        $this->assertSame(100, (int) GeneralStanding::where('team_id', $teams[0]->id)->firstOrFail()->total_points);

        // Reopening removes its points from GeneralStanding!
        $this->post(route('admin.disciplines.toggle-status', $football))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('active', $football->fresh()->status);
        $this->assertSame(0, (int) GeneralStanding::where('team_id', $teams[0]->id)->firstOrFail()->total_points);
    }

    public function test_timed_trial_calculates_official_time_and_ranks_ascending(): void
    {
        GlobalSetting::set('general_points_scheme', '100,75');
        $organizer = User::factory()->create(['role' => 'organizer']);
        $admin = User::factory()->create(['role' => 'admin']);
        [$teamA, $teamB] = Team::factory()->count(2)->create();

        $relay = Discipline::factory()->create([
            'name' => 'Postas',
            'slug' => 'postas',
            'competition_mode' => 'timed_trial',
        ]);

        // Team A: 10:00 + 01:00 penalty = 11:00 (660s)
        $this->actingAs($organizer)->post(route('timed-records.save', [$relay, $teamA]), [
            'raw_hours' => 0, 'raw_minutes' => 10, 'raw_seconds' => 0,
            'penalty_hours' => 0, 'penalty_minutes' => 1, 'penalty_seconds' => 0,
        ])->assertRedirect();

        // Team B: 10:20 + 00:00 penalty = 10:20 (620s) -> faster -> 1st place!
        $this->actingAs($organizer)->post(route('timed-records.save', [$relay, $teamB]), [
            'raw_hours' => 0, 'raw_minutes' => 10, 'raw_seconds' => 20,
            'penalty_hours' => 0, 'penalty_minutes' => 0, 'penalty_seconds' => 0,
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.disciplines.toggle-status', $relay))->assertRedirect();

        $this->assertSame(100, (int) GeneralStanding::where('team_id', $teamB->id)->firstOrFail()->total_points);
        $this->assertSame(75, (int) GeneralStanding::where('team_id', $teamA->id)->firstOrFail()->total_points);
    }
}
