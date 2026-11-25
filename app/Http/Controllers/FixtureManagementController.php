<?php

namespace App\Http\Controllers;

use App\Models\Discipline;
use App\Models\Team;
use App\Models\TimedRecord;
use App\Models\TournamentMatch;
use App\Services\FixtureGeneratorService;
use App\Services\StandingCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FixtureManagementController extends Controller
{
    public function __construct(
        private readonly FixtureGeneratorService $generator,
        private readonly StandingCalculatorService $standings,
    ) {}

    public function generate(Request $request, Discipline $discipline): RedirectResponse
    {
        $created = $this->generator->generateRoundRobin(
            $discipline,
            $request->boolean('replace_unplayed')
        );
        $this->standings->recalculateDisciplineStandings($discipline);

        return redirect()
            ->route('public.fixture', ['disciplina' => $discipline->slug])
            ->with('success', 'Se generaron '.$created.' encuentros en '.$discipline->name.'.');
    }

    public function storeMatch(Request $request, Discipline $discipline): RedirectResponse
    {
        if ($discipline->isClosed() || $discipline->isTimedTrial()) {
            return back()->withErrors(['fixture' => 'No se pueden agregar encuentros en esta disciplina.']);
        }

        $validated = $request->validate([
            'stage' => ['required', 'in:qualifying,semifinal,third_place,final,tie_break'],
            'round' => ['required', 'integer', 'min:1', 'max:99'],
            'home_team_id' => ['nullable', 'exists:teams,id'],
            'away_team_id' => ['nullable', 'exists:teams,id', 'different:home_team_id'],
            'scheduled_at' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        $isConfirmed = filled($validated['home_team_id'] ?? null) && filled($validated['away_team_id'] ?? null);

        TournamentMatch::create([
            'discipline_id' => $discipline->id,
            'stage' => $validated['stage'],
            'round' => (int) $validated['round'],
            'home_team_id' => $validated['home_team_id'] ?: null,
            'away_team_id' => $validated['away_team_id'] ?: null,
            'scheduled_at' => $validated['scheduled_at'] ?: null,
            'location' => $validated['location'] ?: $discipline->location,
            'status' => 'scheduled',
            'is_confirmed' => $isConfirmed,
        ]);

        return redirect()
            ->route('public.fixture', ['disciplina' => $discipline->slug])
            ->with('success', 'Encuentro agregado a '.$discipline->name.'.');
    }

    public function updateMatch(Request $request, TournamentMatch $match): RedirectResponse
    {
        $discipline = $match->discipline;
        if ($discipline->isClosed()) {
            return back()->withErrors(['fixture' => 'La disciplina ya está cerrada. Reabrila desde Configuración para editar resultados.']);
        }

        $validated = $request->validate([
            'home_team_id' => ['nullable', 'exists:teams,id'],
            'away_team_id' => ['nullable', 'exists:teams,id', 'different:home_team_id'],
            'scheduled_at' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:scheduled,in_progress,completed,cancelled'],
            'home_score' => ['nullable', 'integer', 'min:0', 'max:999'],
            'away_score' => ['nullable', 'integer', 'min:0', 'max:999'],
            'winner_team_id' => ['nullable', 'exists:teams,id'],
            'sets_score' => ['nullable', 'array'],
            'sets_score.*.home' => ['nullable', 'integer', 'min:0', 'max:99'],
            'sets_score.*.away' => ['nullable', 'integer', 'min:0', 'max:99'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $homeTeamId = $validated['home_team_id'] ?? $match->home_team_id;
        $awayTeamId = $validated['away_team_id'] ?? $match->away_team_id;
        $isConfirmed = filled($homeTeamId) && filled($awayTeamId);

        if (! $isConfirmed && $validated['status'] === 'completed') {
            return back()->withErrors(['fixture' => 'Definí ambos equipos antes de marcar el encuentro como finalizado.']);
        }

        $sets = null;
        if (! empty($validated['sets_score'])) {
            $sets = collect($validated['sets_score'])
                ->filter(static fn (array $set): bool => isset($set['home'], $set['away']) && $set['home'] !== '' && $set['away'] !== '')
                ->map(static fn (array $set): array => ['home' => (int) $set['home'], 'away' => (int) $set['away']])
                ->values()
                ->all();
        }

        $winnerId = $validated['winner_team_id'] ?? null;
        if ($winnerId && ! in_array((int) $winnerId, [(int) $homeTeamId, (int) $awayTeamId], true)) {
            return back()->withErrors(['winner_team_id' => 'El ganador debe ser uno de los dos equipos del encuentro.']);
        }

        $match->update([
            'home_team_id' => $homeTeamId,
            'away_team_id' => $awayTeamId,
            'is_confirmed' => $isConfirmed,
            'scheduled_at' => array_key_exists('scheduled_at', $validated) ? ($validated['scheduled_at'] ?: null) : $match->scheduled_at,
            'location' => array_key_exists('location', $validated) ? ($validated['location'] ?: null) : $match->location,
            'status' => $validated['status'],
            'home_score' => $validated['home_score'] ?? null,
            'away_score' => $validated['away_score'] ?? null,
            'sets_score' => $sets !== [] ? $sets : null,
            'winner_team_id' => $winnerId ?: null,
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->standings->recalculateDisciplineStandings($discipline);

        return redirect()
            ->route('public.fixture', ['disciplina' => $discipline->slug])
            ->with('success', 'Encuentro actualizado y tabla recalculada.');
    }

    public function destroyMatch(TournamentMatch $match): RedirectResponse
    {
        $discipline = $match->discipline;
        if ($discipline->isClosed()) {
            return back()->withErrors(['fixture' => 'No se pueden eliminar encuentros de una disciplina cerrada.']);
        }

        $match->delete();
        $this->standings->recalculateDisciplineStandings($discipline);

        return redirect()
            ->route('public.fixture', ['disciplina' => $discipline->slug])
            ->with('success', 'Encuentro eliminado.');
    }

    public function saveTimedRecord(Request $request, Discipline $discipline, Team $team): RedirectResponse
    {
        if ($discipline->isClosed() || ! $discipline->isTimedTrial()) {
            return back()->withErrors(['timed' => 'No es posible guardar tiempos en esta disciplina.']);
        }

        $validated = $request->validate([
            'scheduled_at' => ['nullable', 'date'],
            'raw_hours' => ['nullable', 'integer', 'min:0', 'max:23'],
            'raw_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'raw_seconds' => ['nullable', 'integer', 'min:0', 'max:59'],
            'penalty_hours' => ['nullable', 'integer', 'min:0', 'max:23'],
            'penalty_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'penalty_seconds' => ['nullable', 'integer', 'min:0', 'max:59'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $rawTotal = ((int) ($validated['raw_hours'] ?? 0) * 3600)
            + ((int) ($validated['raw_minutes'] ?? 0) * 60)
            + (int) ($validated['raw_seconds'] ?? 0);

        $penaltyTotal = ((int) ($validated['penalty_hours'] ?? 0) * 3600)
            + ((int) ($validated['penalty_minutes'] ?? 0) * 60)
            + (int) ($validated['penalty_seconds'] ?? 0);

        $hasTime = $rawTotal > 0;
        $record = TimedRecord::firstOrNew([
            'discipline_id' => $discipline->id,
            'team_id' => $team->id,
        ]);

        if (array_key_exists('scheduled_at', $validated)) {
            $record->scheduled_at = $validated['scheduled_at'] ?: null;
        }
        if ($hasTime) {
            $record->raw_time_seconds = $rawTotal;
            $record->penalty_seconds = $penaltyTotal;
            $record->official_time_seconds = $rawTotal + $penaltyTotal;
            $record->is_confirmed = true;
        }
        $record->notes = $validated['notes'] ?? $record->notes;
        $record->save();

        $this->standings->recalculateDisciplineStandings($discipline);

        return redirect()
            ->route('public.fixture', ['disciplina' => $discipline->slug])
            ->with('success', 'Registro actualizado para '.$team->short_name.'.');
    }
}
