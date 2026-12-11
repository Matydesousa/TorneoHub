<?php

namespace App\Models;

use Database\Factories\DisciplineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Discipline extends Model
{
    /** @use HasFactory<DisciplineFactory> */
    use HasFactory;

    public const MODES = [
        'points_match' => 'Encuentros por puntos (ej. Fútbol, Básquet, Handball)',
        'sets_match' => 'Encuentros por sets (ej. Vóley, Pádel, Tenis)',
        'winner_only' => 'Encuentros con ganador único (ej. Cinchada, Ajedrez)',
        'timed_trial' => 'Prueba cronometrada con penalizaciones (ej. Postas, Atletismo)',
    ];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'competition_mode',
        'scoring_rules',
        'roster_rules',
        'status',
        'is_roster_locked',
        'scheduled_at',
        'location',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'scoring_rules' => 'array',
            'roster_rules' => 'array',
            'is_roster_locked' => 'boolean',
            'scheduled_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    public function rosters(): HasMany
    {
        return $this->hasMany(Roster::class);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(TournamentMatch::class);
    }

    public function timedRecords(): HasMany
    {
        return $this->hasMany(TimedRecord::class);
    }

    public function standings(): HasMany
    {
        return $this->hasMany(DisciplineStanding::class)->orderBy('position');
    }

    public function isTimedTrial(): bool
    {
        return $this->competition_mode === 'timed_trial';
    }

    public function isMatchBased(): bool
    {
        return ! $this->isTimedTrial();
    }

    public function isSetsMatch(): bool
    {
        return $this->competition_mode === 'sets_match';
    }

    public function isWinnerOnly(): bool
    {
        return $this->competition_mode === 'winner_only';
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    public function competitionModeLabel(): string
    {
        return match ($this->competition_mode) {
            'points_match' => 'Por puntos',
            'sets_match' => 'Por sets',
            'winner_only' => 'Ganador directo',
            'timed_trial' => 'Prueba cronometrada',
            default => 'Personalizada',
        };
    }

    /** @return array{points_win: int, points_draw: int, points_loss: int, best_of_sets: int, sets_target: int, has_final: bool, has_third_place: bool} */
    public function scoringRules(): array
    {
        $rules = is_array($this->scoring_rules) ? $this->scoring_rules : [];

        return [
            'points_win' => (int) ($rules['points_win'] ?? ($this->isSetsMatch() ? 2 : 3)),
            'points_draw' => (int) ($rules['points_draw'] ?? ($this->competition_mode === 'points_match' ? 1 : 0)),
            'points_loss' => (int) ($rules['points_loss'] ?? 0),
            'best_of_sets' => max(1, (int) ($rules['best_of_sets'] ?? 3)),
            'sets_target' => max(1, (int) ($rules['sets_target'] ?? 25)),
            'has_final' => (bool) ($rules['has_final'] ?? false),
            'has_third_place' => (bool) ($rules['has_third_place'] ?? false),
        ];
    }

    /** @return array{min_starters: int, max_starters: int, min_substitutes: int, max_substitutes: int, min_female_starters: int, min_male_starters: int, required_roles: list<string>, min_age: ?int, max_age: ?int, allowed_categories: list<string>, category_quotas: list<array{category: string, min: ?int, max: ?int}>, require_photo: bool, require_document: bool} */
    public function rosterRules(): array
    {
        $rules = is_array($this->roster_rules) ? $this->roster_rules : [];
        $roles = collect($rules['required_roles'] ?? [])
            ->map(static fn (mixed $role): string => trim((string) $role))
            ->filter()
            ->values()
            ->all();

        $allowedCategories = collect($rules['allowed_categories'] ?? [])
            ->map(static fn (mixed $cat): string => trim((string) $cat))
            ->filter()
            ->unique(static fn (string $cat): string => mb_strtolower($cat))
            ->values()
            ->all();

        $categoryQuotas = collect($rules['category_quotas'] ?? [])
            ->filter(static fn (mixed $quota): bool => is_array($quota) && trim((string) ($quota['category'] ?? '')) !== '')
            ->map(static fn (array $quota): array => [
                'category' => trim((string) $quota['category']),
                'min' => isset($quota['min']) && $quota['min'] !== '' && $quota['min'] !== null ? max(0, (int) $quota['min']) : null,
                'max' => isset($quota['max']) && $quota['max'] !== '' && $quota['max'] !== null ? max(0, (int) $quota['max']) : null,
            ])
            ->values()
            ->all();

        $minAge = isset($rules['min_age']) && $rules['min_age'] !== '' && $rules['min_age'] !== null
            ? max(1, (int) $rules['min_age'])
            : null;
        $maxAge = isset($rules['max_age']) && $rules['max_age'] !== '' && $rules['max_age'] !== null
            ? max(1, (int) $rules['max_age'])
            : null;

        $minStarters = max(1, (int) ($rules['min_starters'] ?? 5));
        $maxStarters = max($minStarters, (int) ($rules['max_starters'] ?? $minStarters));
        $minSubstitutes = max(0, (int) ($rules['min_substitutes'] ?? 0));
        $maxSubstitutes = max($minSubstitutes, (int) ($rules['max_substitutes'] ?? max($minSubstitutes, 5)));

        return [
            'min_starters' => $minStarters,
            'max_starters' => $maxStarters,
            'min_substitutes' => $minSubstitutes,
            'max_substitutes' => $maxSubstitutes,
            'min_female_starters' => max(0, (int) ($rules['min_female_starters'] ?? 0)),
            'min_male_starters' => max(0, (int) ($rules['min_male_starters'] ?? 0)),
            'required_roles' => $roles,
            'min_age' => $minAge,
            'max_age' => $maxAge,
            'allowed_categories' => $allowedCategories,
            'category_quotas' => $categoryQuotas,
            'require_photo' => (bool) ($rules['require_photo'] ?? false),
            'require_document' => (bool) ($rules['require_document'] ?? false),
        ];
    }

    public function formatCategoryQuotas(): string
    {
        return collect($this->rosterRules()['category_quotas'])
            ->map(static function (array $quota): string {
                $min = $quota['min'];
                $max = $quota['max'];
                if ($min !== null && $max !== null) {
                    return $quota['category'].':'.$min.'-'.$max;
                }
                if ($min !== null) {
                    return $quota['category'].':'.$min;
                }
                if ($max !== null) {
                    return $quota['category'].':0-'.$max;
                }

                return '';
            })
            ->filter()
            ->implode(', ');
    }

    /** @return list<array{category: string, min: ?int, max: ?int}> */
    public static function parseCategoryQuotas(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        $quotas = [];
        foreach (explode(',', $raw) as $part) {
            $item = trim($part);
            if ($item === '' || ! str_contains($item, ':')) {
                continue;
            }

            [$categoryPart, $rangePart] = array_map('trim', explode(':', $item, 2));
            if ($categoryPart === '' || $rangePart === '') {
                continue;
            }

            if (preg_match('/^(\d+)\s*-\s*(\d+)$/', $rangePart, $m)) {
                $min = (int) $m[1];
                $max = max($min, (int) $m[2]);
                $quotas[] = ['category' => $categoryPart, 'min' => $min, 'max' => $max];
            } elseif (ctype_digit($rangePart)) {
                $quotas[] = ['category' => $categoryPart, 'min' => (int) $rangePart, 'max' => null];
            }
        }

        return $quotas;
    }
}
