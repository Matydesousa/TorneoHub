<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Discipline;
use App\Services\StandingCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DisciplineAdminController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateDiscipline($request);

        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug !== '' ? $baseSlug : 'disciplina';
        $counter = 2;
        while (Discipline::where('slug', $slug)->exists()) {
            $slug = ($baseSlug !== '' ? $baseSlug : 'disciplina').'-'.$counter;
            $counter++;
        }

        Discipline::create([
            'name' => trim($validated['name']),
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'competition_mode' => $validated['competition_mode'],
            'scoring_rules' => $this->buildScoringRules($request, $validated['competition_mode']),
            'roster_rules' => $this->buildRosterRules($request),
            'status' => 'active',
            'is_roster_locked' => false,
            'scheduled_at' => ($validated['scheduled_at'] ?? null) ?: null,
            'location' => ($validated['location'] ?? null) ?: null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return back()->with('success', 'Disciplina creada correctamente.');
    }

    public function update(Request $request, Discipline $discipline, StandingCalculatorService $standings): RedirectResponse
    {
        $validated = $this->validateDiscipline($request);

        $discipline->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'competition_mode' => $validated['competition_mode'],
            'scoring_rules' => $this->buildScoringRules($request, $validated['competition_mode']),
            'roster_rules' => $this->buildRosterRules($request),
            'scheduled_at' => ($validated['scheduled_at'] ?? null) ?: null,
            'location' => ($validated['location'] ?? null) ?: null,
            'sort_order' => (int) ($validated['sort_order'] ?? $discipline->sort_order),
        ]);

        if (! $discipline->isClosed()) {
            $standings->recalculateDisciplineStandings($discipline);
        }

        return back()->with('success', 'Disciplina actualizada.');
    }

    public function destroy(Discipline $discipline, StandingCalculatorService $standings): RedirectResponse
    {
        $discipline->delete();
        $standings->recalculateGeneralStandings();

        return back()->with('success', 'Disciplina eliminada.');
    }

    public function toggleStatus(Discipline $discipline, StandingCalculatorService $standings): RedirectResponse
    {
        if ($discipline->isClosed()) {
            $standings->reopenDiscipline($discipline);

            return back()->with('success', 'Disciplina reabierta. Ya no suma puntos definitivos en la tabla general hasta volver a cerrarse.');
        }

        $standings->finalizeDiscipline($discipline);

        return back()->with('success', 'Disciplina finalizada y cerrada. Sus puntos ya impactan en la tabla general.');
    }

    public function toggleRosterLock(Discipline $discipline): RedirectResponse
    {
        $discipline->update(['is_roster_locked' => ! $discipline->is_roster_locked]);

        return back()->with('success', $discipline->is_roster_locked
            ? 'Inscripciones bloqueadas para '.$discipline->name.'.'
            : 'Inscripciones habilitadas para '.$discipline->name.'.');
    }

    /** @return array<string, mixed> */
    private function validateDiscipline(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'competition_mode' => ['required', 'in:points_match,sets_match,winner_only,timed_trial'],
            'scheduled_at' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'points_win' => ['nullable', 'integer', 'min:0', 'max:100'],
            'points_draw' => ['nullable', 'integer', 'min:0', 'max:100'],
            'points_loss' => ['nullable', 'integer', 'min:0', 'max:100'],
            'best_of_sets' => ['nullable', 'integer', 'min:1', 'max:9'],
            'sets_target' => ['nullable', 'integer', 'min:1', 'max:100'],
            'has_final' => ['nullable', 'boolean'],
            'has_third_place' => ['nullable', 'boolean'],
            'min_starters' => ['required', 'integer', 'min:1', 'max:100'],
            'max_starters' => ['required', 'integer', 'min:1', 'max:100', 'gte:min_starters'],
            'min_substitutes' => ['required', 'integer', 'min:0', 'max:100'],
            'max_substitutes' => ['required', 'integer', 'min:0', 'max:100', 'gte:min_substitutes'],
            'min_female_starters' => ['nullable', 'integer', 'min:0', 'max:100'],
            'min_male_starters' => ['nullable', 'integer', 'min:0', 'max:100'],
            'required_roles' => ['nullable', 'string', 'max:255'],
            'min_age' => ['nullable', 'integer', 'min:1', 'max:120'],
            'max_age' => ['nullable', 'integer', 'min:1', 'max:120', Rule::when($request->filled('min_age'), ['gte:min_age'])],
            'allowed_categories' => ['nullable', 'string', 'max:500'],
            'category_quotas' => ['nullable', 'string', 'max:500'],
            'require_photo' => ['nullable', 'boolean'],
            'require_document' => ['nullable', 'boolean'],
        ]);
    }

    /** @return array<string, mixed> */
    private function buildScoringRules(Request $request, string $mode): array
    {
        return [
            'points_win' => $request->integer('points_win', $mode === 'sets_match' ? 2 : 3),
            'points_draw' => $request->integer('points_draw', $mode === 'points_match' ? 1 : 0),
            'points_loss' => $request->integer('points_loss', 0),
            'best_of_sets' => max(1, $request->integer('best_of_sets', 3)),
            'sets_target' => max(1, $request->integer('sets_target', 25)),
            'has_final' => $request->boolean('has_final'),
            'has_third_place' => $request->boolean('has_third_place'),
        ];
    }

    /** @return array<string, mixed> */
    private function buildRosterRules(Request $request): array
    {
        $roles = collect(explode(',', (string) $request->input('required_roles', '')))
            ->map(static fn (string $role): string => trim($role))
            ->filter()
            ->values()
            ->all();

        $allowedCategories = collect(explode(',', (string) $request->input('allowed_categories', '')))
            ->map(static fn (string $cat): string => trim($cat))
            ->filter()
            ->unique(static fn (string $cat): string => mb_strtolower($cat))
            ->values()
            ->all();

        return [
            'min_starters' => $request->integer('min_starters', 5),
            'max_starters' => $request->integer('max_starters', 11),
            'min_substitutes' => $request->integer('min_substitutes', 0),
            'max_substitutes' => $request->integer('max_substitutes', 5),
            'min_female_starters' => max(0, $request->integer('min_female_starters', 0)),
            'min_male_starters' => max(0, $request->integer('min_male_starters', 0)),
            'required_roles' => $roles,
            'min_age' => $request->filled('min_age') ? $request->integer('min_age') : null,
            'max_age' => $request->filled('max_age') ? $request->integer('max_age') : null,
            'allowed_categories' => $allowedCategories,
            'category_quotas' => Discipline::parseCategoryQuotas($request->input('category_quotas')),
            'require_photo' => $request->boolean('require_photo'),
            'require_document' => $request->boolean('require_document'),
        ];
    }
}
