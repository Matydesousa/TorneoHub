<?php

namespace Tests\Feature;

use App\Models\Discipline;
use App\Models\GlobalSetting;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_access_configuration_and_manage_tournament_entities(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $organizer = User::factory()->create(['role' => 'organizer']);

        $this->get(route('admin.settings.index'))->assertRedirectToRoute('login');
        $this->actingAs($organizer)->get(route('admin.settings.index'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.settings.index'))->assertOk();

        $this->post(route('admin.settings.update'), [
            'tournament_title' => 'Copa Primavera 2027',
            'tournament_subtitle' => 'Edición Abierta',
            'organization_name' => 'Club Central',
            'official_publisher_label' => 'Prensa Oficial',
            'tournament_description' => 'Descripción personalizada',
            'general_points_scheme' => '50, 30, 20, 10',
            'max_registrations_per_team' => 30,
            'participant_document_label' => 'Ficha médica',
            'require_auth_for_images' => 1,
            'require_participant_document' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('Copa Primavera 2027', GlobalSetting::tournamentTitle());
        $this->assertSame([50, 30, 20, 10], GlobalSetting::generalPointsScheme());
        $this->assertTrue(GlobalSetting::requireAuthForImages());
        $this->assertTrue(GlobalSetting::requireParticipantDocument());

        $this->post(route('admin.teams.store'), [
            'name' => 'Los Pumas FC',
            'short_name' => 'Pumas',
            'manager_email' => 'pumas@example.com',
            'manager_password' => 'segura12345',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $team = Team::where('short_name', 'Pumas')->firstOrFail();
        $this->assertDatabaseHas('users', [
            'email' => 'pumas@example.com',
            'role' => 'team_manager',
            'team_id' => $team->id,
        ]);

        $this->post(route('admin.disciplines.store'), [
            'name' => 'Básquet 3x3',
            'competition_mode' => 'points_match',
            'points_win' => 2,
            'points_draw' => 0,
            'points_loss' => 1,
            'min_starters' => 3,
            'max_starters' => 3,
            'min_substitutes' => 0,
            'max_substitutes' => 1,
            'required_roles' => 'Capitán',
            'has_final' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $discipline = Discipline::where('name', 'Básquet 3x3')->firstOrFail();
        $this->assertSame('points_match', $discipline->competition_mode);
        $this->assertSame(3, $discipline->rosterRules()['min_starters']);
        $this->assertSame(['Capitán'], $discipline->rosterRules()['required_roles']);
    }

    public function test_admin_cannot_delete_self_or_impersonate_safely_back_and_forth(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $organizer = User::factory()->create(['role' => 'organizer']);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))
            ->assertSessionHasErrors('user');

        $this->post(route('admin.users.impersonate', $organizer))
            ->assertRedirectToRoute('public.home');
        $this->assertAuthenticatedAs($organizer);

        $this->post(route('impersonation.destroy'))
            ->assertRedirectToRoute('admin.settings.index');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_can_customize_theme_preset_custom_colors_and_layout_styles(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $organizer = User::factory()->create(['role' => 'organizer']);

        $this->actingAs($organizer)->post(route('admin.appearance.update'), [
            'theme_preset' => 'crimson',
            'theme_header_style' => 'solid',
            'theme_hero_style' => 'banner',
            'theme_card_radius' => 'pill',
            'theme_surface_style' => 'warm',
        ])->assertForbidden();

        $this->actingAs($admin)->post(route('admin.appearance.update'), [
            'theme_preset' => 'crimson',
            'theme_header_style' => 'solid',
            'theme_hero_style' => 'banner',
            'theme_card_radius' => 'pill',
            'theme_surface_style' => 'warm',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('crimson', GlobalSetting::themePreset());
        $this->assertSame('solid', GlobalSetting::themeHeaderStyle());
        $this->assertSame('banner', GlobalSetting::themeHeroStyle());
        $this->assertSame('pill', GlobalSetting::themeCardRadius());
        $this->assertSame('warm', GlobalSetting::themeSurfaceStyle());

        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('--brand-600: 225 29 72;', false)
            ->assertSee('--th-radius: 1.5rem;', false);

        $this->actingAs($admin)->post(route('admin.appearance.update'), [
            'theme_preset' => 'custom',
            'theme_primary_color' => '#112233',
            'theme_accent_color' => '#ff8800',
            'theme_header_style' => 'minimal',
            'theme_hero_style' => 'compact',
            'theme_card_radius' => 'sharp',
            'theme_surface_style' => 'contrast',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('--brand-600: 17 34 51;', false)
            ->assertSee('--accent-500: 255 136 0;', false)
            ->assertSee('--th-radius: 0.5rem;', false);
    }
}
