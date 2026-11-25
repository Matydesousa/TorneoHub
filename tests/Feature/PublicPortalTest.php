<?php

namespace Tests\Feature;

use App\Models\Discipline;
use App\Models\Participant;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_after_seeding_and_never_leak_private_participant_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $team = Team::firstOrFail();
        $discipline = Discipline::firstOrFail();
        $participant = Participant::factory()->for($team)->create([
            'document_number' => '99887766',
            'observations' => 'Nota interna reservada',
            'document_notes' => 'Observación documental privada',
        ]);
        $team->rosters()->create([
            'discipline_id' => $discipline->id,
            'participant_id' => $participant->id,
            'is_starter' => true,
        ]);

        $this->get(route('public.home'))->assertOk()->assertSee('TorneoHub')->assertSee('Tabla general');
        $this->get(route('public.standings'))->assertOk()->assertSee('Tabla general acumulada');
        $this->get(route('public.fixture'))->assertOk()->assertSee($discipline->name);
        $this->get(route('public.teams'))->assertOk()->assertSee($team->name);
        $this->get(route('public.help'))->assertOk()->assertSee('Ayuda de TorneoHub');

        $this->get(route('public.team', $team))
            ->assertOk()
            ->assertSee($participant->fullName())
            ->assertDontSee('99887766')
            ->assertDontSee('Nota interna reservada')
            ->assertDontSee('Observación documental privada');
    }

    public function test_private_document_download_requires_authorized_team_or_operator(): void
    {
        $this->seed(DatabaseSeeder::class);
        [$teamA, $teamB] = Team::orderBy('id')->take(2)->get();
        $participant = Participant::factory()->for($teamA)->approved()->create();
        $otherManager = User::factory()->create(['role' => 'team_manager', 'team_id' => $teamB->id]);

        $this->get(route('participants.document', $participant))->assertRedirectToRoute('login');
        $this->actingAs($otherManager)->get(route('participants.document', $participant))->assertForbidden();
    }

    public function test_login_page_renders_and_authenticates_seeded_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Iniciar sesión')
            ->assertSee('Correo electrónico');

        $this->post(route('login.store'), [
            'email' => 'admin@torneohub.local',
            'password' => 'admin12345',
        ])->assertRedirect();

        $this->assertAuthenticated();
    }
}
