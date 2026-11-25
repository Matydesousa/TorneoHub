<?php

namespace Tests\Feature;

use App\Models\Discipline;
use App\Models\GlobalSetting;
use App\Models\Participant;
use App\Models\Publication;
use App\Models\PublicationMedia;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicationAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_can_publish_and_author_or_operator_can_delete(): void
    {
        Storage::fake('local');
        $team = Team::factory()->create(['short_name' => 'Norte']);
        $author = User::factory()->create(['role' => 'team_manager', 'team_id' => $team->id]);
        $outsider = User::factory()->create(['role' => 'team_manager', 'team_id' => $team->id]);
        $organizer = User::factory()->create(['role' => 'organizer']);

        $this->post(route('publications.store'), ['body' => 'Sin login'])->assertRedirectToRoute('login');

        $this->actingAs($author)->post(route('publications.store'), [
            'body' => 'Gran jornada deportiva',
            'media' => [UploadedFile::fake()->image('foto.jpg')],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $publication = Publication::sole();
        $media = $publication->mediaItems()->sole();
        Storage::disk('local')->assertExists($media->path);

        $this->actingAs($outsider)->delete(route('publications.destroy', $publication))->assertForbidden();

        $this->actingAs($organizer)->delete(route('publications.destroy', $publication))->assertRedirect();
        $this->assertModelMissing($publication);
        Storage::disk('local')->assertMissing($media->path);
    }

    public function test_image_authentication_setting_gates_both_publication_images_and_team_profile_photos(): void
    {
        Storage::fake('local');
        $team = Team::factory()->create();
        $discipline = Discipline::factory()->create();
        $user = User::factory()->create(['role' => 'team_manager', 'team_id' => $team->id]);

        $photoPath = UploadedFile::fake()->image('perfil.jpg')->store('photos/participants', 'local');
        $participant = Participant::factory()->for($team)->create(['photo_path' => $photoPath]);
        $team->rosters()->create([
            'discipline_id' => $discipline->id,
            'participant_id' => $participant->id,
            'is_starter' => true,
        ]);

        $pubImagePath = UploadedFile::fake()->image('evento.jpg')->store('publications', 'local');
        $publication = Publication::factory()->for($user)->create();
        $media = PublicationMedia::factory()->for($publication)->create(['path' => $pubImagePath, 'type' => 'image']);

        // When require_auth_for_images = 0 -> public access allowed.
        GlobalSetting::set('require_auth_for_images', '0');
        $this->get(route('participants.photo', $participant))->assertOk();
        $this->get(route('publication-media.show', $media))->assertOk();
        $this->get(route('public.home'))->assertSee(route('publication-media.show', $media));

        // When require_auth_for_images = 1 -> guests redirected to login and see prompt card.
        GlobalSetting::set('require_auth_for_images', '1');
        $this->get(route('participants.photo', $participant))->assertRedirectToRoute('login');
        $this->get(route('publication-media.show', $media))->assertRedirectToRoute('login');
        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('Iniciar sesión para visualizar la imagen.')
            ->assertSee('Contacte con el delegado de su equipo.')
            ->assertDontSee(route('publication-media.show', $media));
        $this->get(route('public.team', $team))
            ->assertOk()
            ->assertSee('Iniciar sesión para visualizar la imagen.')
            ->assertDontSee(route('participants.photo', $participant));

        // Authenticated user still sees images normally.
        $this->actingAs($user)->get(route('participants.photo', $participant))->assertOk();
        $this->actingAs($user)->get(route('publication-media.show', $media))->assertOk();
        $this->actingAs($user)->get(route('public.home'))->assertSee(route('publication-media.show', $media));
    }

    public function test_paused_videos_return_503_with_no_store_header(): void
    {
        GlobalSetting::set('publication_videos_paused', '1');
        $media = PublicationMedia::factory()->create(['type' => 'video', 'path' => 'publications/clip.mp4']);

        $response = $this->get(route('publication-media.show', $media));

        $response->assertStatus(503);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }
}
