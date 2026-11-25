<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class GlobalSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function get(string $key, ?string $default = null): ?string
    {
        try {
            if (! Schema::hasTable('global_settings')) {
                return $default;
            }
        } catch (\Throwable) {
            return $default;
        }

        return static::where('key', $key)->value('value') ?? $default;
    }

    public static function set(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function tournamentTitle(): string
    {
        return static::get('tournament_title', 'TorneoHub') ?: 'TorneoHub';
    }

    public static function tournamentSubtitle(): string
    {
        return static::get('tournament_subtitle', 'Certamen multidisciplina configurable') ?: 'Certamen multidisciplina configurable';
    }

    public static function organizationName(): string
    {
        return static::get('organization_name', 'Organización del Torneo') ?: 'Organización del Torneo';
    }

    public static function officialPublisherLabel(): string
    {
        return static::get('official_publisher_label', 'Organización oficial') ?: 'Organización oficial';
    }

    public static function tournamentDescription(): string
    {
        return static::get('tournament_description', 'Toda la información del certamen en un solo lugar. Consultá el fixture, seguí las posiciones, conocé los equipos y compartí las novedades.') ?: '';
    }

    public static function requireAuthForImages(): bool
    {
        return static::get('require_auth_for_images', '0') === '1';
    }

    public static function requireParticipantDocument(): bool
    {
        return static::get('require_participant_document', '0') === '1';
    }

    public static function participantDocumentLabel(): string
    {
        return static::get('participant_document_label', 'Documentación / Apto físico') ?: 'Documentación / Apto físico';
    }

    public static function publicationVideosPaused(): bool
    {
        return static::get('publication_videos_paused', '0') === '1';
    }

    public static function maxRegistrationsPerTeam(): ?int
    {
        $raw = static::get('max_registrations_per_team');
        if ($raw === null || $raw === '' || (int) $raw <= 0) {
            return null;
        }

        return (int) $raw;
    }

    public static function registrationDeadline(): ?Carbon
    {
        $raw = static::get('registration_deadline');
        if (! $raw) {
            return null;
        }

        return Carbon::parse($raw);
    }

    /** @return list<int> */
    public static function generalPointsScheme(): array
    {
        $raw = static::get('general_points_scheme', '100,75,50,25,10');
        $values = collect(explode(',', (string) $raw))
            ->map(static fn (string $value): int => max(0, (int) trim($value)))
            ->values()
            ->all();

        return $values !== [] ? $values : [100, 75, 50, 25, 10];
    }

    public static function pointsForPlace(int $place): int
    {
        if ($place < 1) {
            return 0;
        }

        return static::generalPointsScheme()[$place - 1] ?? 0;
    }

    public static function themePreset(): string
    {
        return static::get('theme_preset', 'emerald') ?: 'emerald';
    }

    public static function themePrimaryColor(): string
    {
        return static::get('theme_primary_color', '#059669') ?: '#059669';
    }

    public static function themeAccentColor(): string
    {
        return static::get('theme_accent_color', '#f59e0b') ?: '#f59e0b';
    }

    public static function themeHeaderStyle(): string
    {
        return static::get('theme_header_style', 'glass') ?: 'glass';
    }

    public static function themeHeroStyle(): string
    {
        return static::get('theme_hero_style', 'split') ?: 'split';
    }

    public static function themeCardRadius(): string
    {
        return static::get('theme_card_radius', 'rounded') ?: 'rounded';
    }

    public static function themeSurfaceStyle(): string
    {
        return static::get('theme_surface_style', 'clean') ?: 'clean';
    }
}
