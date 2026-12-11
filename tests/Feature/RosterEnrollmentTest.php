<?php

namespace Tests\Feature;

use App\Models\Discipline;
use App\Models\Participant;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RosterEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_manager_can_enroll_only_in_own_team_and_validation_enforces_configurable_rules(): void
    {
        Storage::fake('local');
        [$teamA, $teamB] = Team::factory()->count(2)->create();
        $managerA = User::factory()->create(['role' => 'team_manager', 'team_id' => $teamA->id]);
        $organizer = User::factory()->create(['role' => 'organizer']);

        $discipline = Discipline::factory()->create([
            'name' => 'Handball Mixto',
            'slug' => 'handball-mixto',
            'roster_rules' => [
                'min_starters' => 2,
                'max_starters' => 4,
                'min_substitutes' => 0,
                'max_substitutes' => 2,
                'min_female_starters' => 1,
                'min_male_starters' => 0,
                'required_roles' => ['Arquero'],
                'require_photo' => true,
                'require_document' => true,
            ],
        ]);

        // Cannot enroll in another team.
        $this->actingAs($managerA)->post(route('rosters.enroll', [$teamB, $discipline]), [
            'first_name' => 'Carlos',
            'last_name' => 'Pérez',
            'is_starter' => 1,
        ])->assertForbidden();

        // Enroll 1st starter (Male, Arquero, with photo & document)
        $this->post(route('rosters.enroll', [$teamA, $discipline]), [
            'first_name' => 'Carlos',
            'last_name' => 'Pérez',
            'document_number' => '30111222',
            'gender' => 'M',
            'is_starter' => 1,
            'role_position' => 'Arquero',
            'photo' => UploadedFile::fake()->image('carlos.jpg'),
            'document' => UploadedFile::fake()->create('apto.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        // Failing validation initially (missing 2nd starter, missing female starter, document not yet approved)
        $this->post(route('rosters.validate', [$teamA, $discipline]))
            ->assertSessionHasErrors('roster');

        // Enroll 2nd starter (Female, Delantera, with photo & document)
        $this->post(route('rosters.enroll', [$teamA, $discipline]), [
            'first_name' => 'Lucía',
            'last_name' => 'Gómez',
            'document_number' => '32222333',
            'gender' => 'F',
            'is_starter' => 1,
            'role_position' => 'Delantera',
            'photo' => UploadedFile::fake()->image('lucia.png'),
            'document' => UploadedFile::fake()->create('apto-lucia.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        // Organizer approves both documents
        foreach (Participant::all() as $participant) {
            $this->actingAs($organizer)->post(route('participants.review', $participant), [
                'document_status' => 'approved',
            ])->assertRedirect();
        }

        // Now validation succeeds!
        $this->actingAs($managerA)->post(route('rosters.validate', [$teamA, $discipline]))
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_rejection_requires_reason_notes_and_locked_team_blocks_manager_writes(): void
    {
        [$team] = Team::factory()->count(1)->create(['is_locked' => true]);
        $manager = User::factory()->create(['role' => 'team_manager', 'team_id' => $team->id]);
        $organizer = User::factory()->create(['role' => 'organizer']);
        $discipline = Discipline::factory()->create();
        $participant = Participant::factory()->for($team)->create();

        $this->actingAs($manager)->post(route('rosters.enroll', [$team, $discipline]), [
            'first_name' => 'Ana',
            'last_name' => 'Ruiz',
            'is_starter' => 1,
        ])->assertSessionHasErrors('roster');

        $this->actingAs($organizer)->post(route('participants.review', $participant), [
            'document_status' => 'rejected',
            'document_notes' => '',
        ])->assertSessionHasErrors('document_notes');

        $this->actingAs($organizer)->post(route('participants.review', $participant), [
            'document_status' => 'rejected',
            'document_notes' => 'Documento vencido',
        ])->assertRedirect();

        $this->assertSame('rejected', $participant->fresh()->document_status);
    }

    public function test_optional_age_and_category_rules_are_enforced_when_configured(): void
    {
        [$team] = Team::factory()->count(1)->create();
        $manager = User::factory()->create(['role' => 'team_manager', 'team_id' => $team->id]);

        $discipline = Discipline::factory()->create([
            'name' => 'Categorías Mixtas',
            'slug' => 'categorias-mixtas',
            'roster_rules' => [
                'min_starters' => 2,
                'max_starters' => 4,
                'min_substitutes' => 0,
                'max_substitutes' => 2,
                'min_age' => 16,
                'max_age' => 21,
                'allowed_categories' => ['Juveniles', 'Mayores'],
                'category_quotas' => [
                    ['category' => 'Juveniles', 'min' => 1, 'max' => null],
                    ['category' => 'Mayores', 'min' => null, 'max' => 1],
                ],
            ],
        ]);

        // Out-of-range age and invalid category
        $this->actingAs($manager)->post(route('rosters.enroll', [$team, $discipline]), [
            'first_name' => 'Lucas',
            'last_name' => 'Díaz',
            'birth_date' => now()->subYears(25)->format('Y-m-d'),
            'category' => 'Senior',
            'is_starter' => 1,
        ])->assertRedirect();

        $this->post(route('rosters.validate', [$team, $discipline]))
            ->assertSessionHasErrors('roster');

        // Replace with valid Juveniles & Mayores within age range
        $team->rosters()->delete();

        $this->post(route('rosters.enroll', [$team, $discipline]), [
            'first_name' => 'Sofía',
            'last_name' => 'Paz',
            'birth_date' => now()->subYears(18)->format('Y-m-d'),
            'category' => 'Juveniles',
            'is_starter' => 1,
        ])->assertRedirect();

        $this->post(route('rosters.enroll', [$team, $discipline]), [
            'first_name' => 'Mateo',
            'last_name' => 'Ríos',
            'birth_date' => now()->subYears(20)->format('Y-m-d'),
            'category' => 'Mayores',
            'is_starter' => 1,
        ])->assertRedirect();

        $this->post(route('rosters.validate', [$team, $discipline]))
            ->assertRedirect()
            ->assertSessionHas('success');
    }
}
