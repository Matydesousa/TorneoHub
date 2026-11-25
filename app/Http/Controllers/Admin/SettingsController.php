<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Discipline;
use App\Models\GlobalSetting;
use App\Models\Team;
use App\Models\User;
use App\Services\StandingCalculatorService;
use App\Services\ThemeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(ThemeService $themes): View
    {
        $teams = Team::orderBy('sort_order')->orderBy('id')->withCount('rosters')->get();
        $disciplines = Discipline::orderBy('sort_order')->orderBy('id')->withCount(['rosters', 'matches', 'timedRecords'])->get();
        $users = User::with('team')->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'organizer' THEN 2 ELSE 3 END")->orderBy('id')->get();

        $settings = [
            'tournament_title' => GlobalSetting::tournamentTitle(),
            'tournament_subtitle' => GlobalSetting::tournamentSubtitle(),
            'organization_name' => GlobalSetting::organizationName(),
            'official_publisher_label' => GlobalSetting::officialPublisherLabel(),
            'tournament_description' => GlobalSetting::tournamentDescription(),
            'registration_deadline' => GlobalSetting::registrationDeadline()?->format('Y-m-d\TH:i') ?? '',
            'general_points_scheme' => implode(', ', GlobalSetting::generalPointsScheme()),
            'max_registrations_per_team' => (string) (GlobalSetting::maxRegistrationsPerTeam() ?? ''),
            'require_auth_for_images' => GlobalSetting::requireAuthForImages(),
            'require_participant_document' => GlobalSetting::requireParticipantDocument(),
            'participant_document_label' => GlobalSetting::participantDocumentLabel(),
            'publication_videos_paused' => GlobalSetting::publicationVideosPaused(),
        ];

        $theme = $themes->current();
        $themeOptions = $themes->options();

        return view('admin.settings.index', compact('teams', 'disciplines', 'users', 'settings', 'theme', 'themeOptions'));
    }

    public function updateAppearance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'theme_preset' => ['required', 'in:emerald,cobalt,crimson,violet,slate,custom'],
            'theme_primary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'theme_accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'theme_header_style' => ['required', 'in:glass,solid,minimal'],
            'theme_hero_style' => ['required', 'in:split,banner,compact'],
            'theme_card_radius' => ['required', 'in:rounded,sharp,pill'],
            'theme_surface_style' => ['required', 'in:clean,warm,contrast'],
        ]);

        GlobalSetting::set('theme_preset', $validated['theme_preset']);
        if (! empty($validated['theme_primary_color'])) {
            GlobalSetting::set('theme_primary_color', strtolower($validated['theme_primary_color']));
        }
        if (! empty($validated['theme_accent_color'])) {
            GlobalSetting::set('theme_accent_color', strtolower($validated['theme_accent_color']));
        }
        GlobalSetting::set('theme_header_style', $validated['theme_header_style']);
        GlobalSetting::set('theme_hero_style', $validated['theme_hero_style']);
        GlobalSetting::set('theme_card_radius', $validated['theme_card_radius']);
        GlobalSetting::set('theme_surface_style', $validated['theme_surface_style']);

        return back()->with('success', 'Apariencia y colores del sitio actualizados.');
    }

    public function updateSettings(Request $request, StandingCalculatorService $standings): RedirectResponse
    {
        $validated = $request->validate([
            'tournament_title' => ['required', 'string', 'max:120'],
            'tournament_subtitle' => ['required', 'string', 'max:160'],
            'organization_name' => ['required', 'string', 'max:120'],
            'official_publisher_label' => ['required', 'string', 'max:80'],
            'tournament_description' => ['nullable', 'string', 'max:1000'],
            'registration_deadline' => ['nullable', 'date'],
            'general_points_scheme' => ['required', 'string', 'max:120'],
            'max_registrations_per_team' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'participant_document_label' => ['required', 'string', 'max:80'],
            'require_auth_for_images' => ['nullable', 'boolean'],
            'require_participant_document' => ['nullable', 'boolean'],
            'publication_videos_paused' => ['nullable', 'boolean'],
        ]);

        $pointsList = collect(explode(',', $validated['general_points_scheme']))
            ->map(static fn (string $part): string => trim($part))
            ->filter(static fn (string $part): bool => $part !== '')
            ->values();

        if ($pointsList->isEmpty() || $pointsList->contains(static fn (string $val): bool => ! ctype_digit($val))) {
            return back()->withErrors([
                'general_points_scheme' => 'Ingresá números enteros separados por coma (ej.: 100, 75, 50, 25, 10).',
            ])->withInput();
        }

        $previousScheme = GlobalSetting::get('general_points_scheme');
        $normalizedScheme = $pointsList->implode(',');

        GlobalSetting::set('tournament_title', trim($validated['tournament_title']));
        GlobalSetting::set('tournament_subtitle', trim($validated['tournament_subtitle']));
        GlobalSetting::set('organization_name', trim($validated['organization_name']));
        GlobalSetting::set('official_publisher_label', trim($validated['official_publisher_label']));
        GlobalSetting::set('tournament_description', trim((string) ($validated['tournament_description'] ?? '')));
        GlobalSetting::set('registration_deadline', ($validated['registration_deadline'] ?? null) ?: null);
        GlobalSetting::set('general_points_scheme', $normalizedScheme);
        GlobalSetting::set('max_registrations_per_team', isset($validated['max_registrations_per_team']) ? (string) $validated['max_registrations_per_team'] : null);
        GlobalSetting::set('participant_document_label', trim($validated['participant_document_label']));
        GlobalSetting::set('require_auth_for_images', $request->boolean('require_auth_for_images') ? '1' : '0');
        GlobalSetting::set('require_participant_document', $request->boolean('require_participant_document') ? '1' : '0');
        GlobalSetting::set('publication_videos_paused', $request->boolean('publication_videos_paused') ? '1' : '0');

        if ($previousScheme !== $normalizedScheme) {
            $standings->refreshAllPointsForNewScheme();
        }

        return back()->with('success', 'Configuración general del torneo actualizada.');
    }
}
