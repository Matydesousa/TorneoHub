<?php

namespace App\Services;

use App\Models\Discipline;
use App\Models\DisciplineStanding;
use App\Models\GeneralStanding;
use App\Models\GlobalSetting;
use App\Models\Team;
use App\Models\TimedRecord;
use App\Models\TournamentMatch;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class StandingCalculatorService
{
    /** @return Collection<int, DisciplineStanding> */
    public function recalculateDisciplineStandings(Discipline $discipline): Collection
    {
        if ($discipline->isClosed()) {
            return DisciplineStanding::where('discipline_id', $discipline->id)
                ->with('team')
                ->orderBy('position')
                ->get();
        }

        if ($discipline->isTimedTrial()) {
            return $this->recalculateTimedStandings($discipline);
        }

        $teams = Team::orderBy('sort_order')->orderBy('id')->get();
        $rules = $discipline->scoringRules();
        $matches = TournamentMatch::where('discipline_id', $discipline->id)
            ->where('is_confirmed', true)
            ->where('stage', 'qualifying')
            ->get()
            ->filter(static fn (TournamentMatch $match): bool => $match->hasResult());

        $table = [];
        foreach ($teams as $team) {
            $table[$team->id] = [
                'team_id' => $team->id,
                'sort_order' => $team->sort_order,
                'name' => $team->name,
                'played' => 0,
                'won' => 0,
                'drawn' => 0,
                'lost' => 0,
                'points' => 0,
                'score_for' => 0,
                'score_against' => 0,
                'score_diff' => 0,
            ];
        }

        foreach ($matches as $match) {
            $homeId = $match->home_team_id;
            $awayId = $match->away_team_id;
            if (! $homeId || ! $awayId || ! isset($table[$homeId], $table[$awayId])) {
                continue;
            }

            $table[$homeId]['played']++;
            $table[$awayId]['played']++;

            $homeScore = (int) ($match->home_score ?? 0);
            $awayScore = (int) ($match->away_score ?? 0);

            if (! $discipline->isWinnerOnly()) {
                $table[$homeId]['score_for'] += $homeScore;
                $table[$homeId]['score_against'] += $awayScore;
                $table[$awayId]['score_for'] += $awayScore;
                $table[$awayId]['score_against'] += $homeScore;
            }

            $winnerId = $match->winnerTeamId();
            if ($winnerId === $homeId) {
                $table[$homeId]['won']++;
                $table[$homeId]['points'] += $rules['points_win'];
                $table[$awayId]['lost']++;
                $table[$awayId]['points'] += $rules['points_loss'];
            } elseif ($winnerId === $awayId) {
                $table[$awayId]['won']++;
                $table[$awayId]['points'] += $rules['points_win'];
                $table[$homeId]['lost']++;
                $table[$homeId]['points'] += $rules['points_loss'];
            } else {
                $table[$homeId]['drawn']++;
                $table[$awayId]['drawn']++;
                $table[$homeId]['points'] += $rules['points_draw'];
                $table[$awayId]['points'] += $rules['points_draw'];
            }
        }

        foreach ($table as &$row) {
            $row['score_diff'] = $row['score_for'] - $row['score_against'];
        }
        unset($row);

        $sorted = collect($table)->sort(function (array $a, array $b) use ($matches): int {
            if ($a['points'] !== $b['points']) {
                return $b['points'] <=> $a['points'];
            }
            if ($a['score_diff'] !== $b['score_diff']) {
                return $b['score_diff'] <=> $a['score_diff'];
            }
            if ($a['score_for'] !== $b['score_for']) {
                return $b['score_for'] <=> $a['score_for'];
            }
            $h2h = $this->headToHead($matches, $a['team_id'], $b['team_id']);
            if ($h2h !== 0) {
                return $h2h;
            }
            if ($a['sort_order'] !== $b['sort_order']) {
                return $a['sort_order'] <=> $b['sort_order'];
            }

            return strcmp($a['name'], $b['name']);
        })->values();

        $finalMatches = TournamentMatch::where('discipline_id', $discipline->id)
            ->where('is_confirmed', true)
            ->whereIn('stage', ['final', 'third_place'])
            ->get()
            ->filter(static fn (TournamentMatch $match): bool => $match->hasResult());

        $orderedRows = $this->applyDefinitionMatches($sorted, $finalMatches);

        $position = 1;
        foreach ($orderedRows as $row) {
            DisciplineStanding::updateOrCreate(
                ['discipline_id' => $discipline->id, 'team_id' => $row['team_id']],
                [
                    'played' => $row['played'],
                    'won' => $row['won'],
                    'drawn' => $row['drawn'],
                    'lost' => $row['lost'],
                    'points' => $row['points'],
                    'score_for' => $row['score_for'],
                    'score_against' => $row['score_against'],
                    'score_diff' => $row['score_diff'],
                    'position' => $position,
                    'tournament_points' => GlobalSetting::pointsForPlace($position),
                ]
            );
            $position++;
        }

        DisciplineStanding::where('discipline_id', $discipline->id)
            ->whereNotIn('team_id', $teams->pluck('id'))
            ->delete();

        $this->recalculateGeneralStandings();

        return DisciplineStanding::where('discipline_id', $discipline->id)
            ->with('team')
            ->orderBy('position')
            ->get();
    }

    public function finalizeDiscipline(Discipline $discipline): void
    {
        $teams = Team::orderBy('sort_order')->orderBy('id')->get();
        if ($teams->isEmpty()) {
            throw ValidationException::withMessages(['discipline' => 'Debe existir al menos un equipo para cerrar la disciplina.']);
        }

        if ($discipline->isTimedTrial()) {
            $records = TimedRecord::where('discipline_id', $discipline->id)
                ->where('is_confirmed', true)
                ->where('official_time_seconds', '>', 0)
                ->get();

            if ($records->isEmpty()) {
                throw ValidationException::withMessages(['discipline' => 'Cargá al menos un tiempo oficial válido antes de cerrar esta disciplina.']);
            }
        } else {
            $matches = $discipline->matches()->where('is_confirmed', true)->where('status', '!=', 'cancelled')->get();
            if ($matches->isEmpty()) {
                throw ValidationException::withMessages(['discipline' => 'No hay encuentros confirmados para cerrar esta disciplina.']);
            }
            if ($matches->contains(static fn (TournamentMatch $match): bool => ! $match->hasResult())) {
                throw ValidationException::withMessages(['discipline' => 'Todos los encuentros confirmados y no cancelados deben estar finalizados con resultado antes de cerrar la disciplina.']);
            }
        }

        $discipline->update(['status' => 'active']);
        $this->recalculateDisciplineStandings($discipline);
        $discipline->update(['status' => 'closed']);
        $this->recalculateGeneralStandings();
    }

    public function reopenDiscipline(Discipline $discipline): void
    {
        $discipline->update(['status' => 'active']);
        $this->recalculateDisciplineStandings($discipline);
        $this->recalculateGeneralStandings();
    }

    public function refreshAllPointsForNewScheme(): void
    {
        foreach (Discipline::all() as $discipline) {
            $standings = DisciplineStanding::where('discipline_id', $discipline->id)->orderBy('position')->get();
            foreach ($standings as $standing) {
                if ($standing->position) {
                    $standing->update(['tournament_points' => GlobalSetting::pointsForPlace($standing->position)]);
                }
            }
        }

        $this->recalculateGeneralStandings();
    }

    /** @return Collection<int, GeneralStanding> */
    public function recalculateGeneralStandings(): Collection
    {
        $teams = Team::orderBy('sort_order')->orderBy('id')->get();
        $closedDisciplines = Discipline::where('status', 'closed')->orderBy('sort_order')->orderBy('id')->get();
        $standingsByTeam = DisciplineStanding::whereIn('discipline_id', $closedDisciplines->pluck('id'))
            ->get()
            ->groupBy('team_id');

        $rows = [];
        foreach ($teams as $team) {
            $teamStandings = $standingsByTeam->get($team->id, collect());
            $breakdown = [];
            $total = 0;

            foreach ($closedDisciplines as $discipline) {
                $entry = $teamStandings->firstWhere('discipline_id', $discipline->id);
                $pts = (int) ($entry?->tournament_points ?? 0);
                $breakdown[$discipline->id] = [
                    'position' => $entry?->position,
                    'points' => $pts,
                ];
                $total += $pts;
            }

            $rows[] = [
                'team_id' => $team->id,
                'sort_order' => $team->sort_order,
                'name' => $team->name,
                'total_points' => $total,
                'discipline_breakdown' => $breakdown,
                'positions' => $teamStandings->pluck('position')->filter()->values()->all(),
            ];
        }

        $maxPlace = max(1, $teams->count());
        $sorted = collect($rows)->sort(function (array $a, array $b) use ($maxPlace): int {
            if ($a['total_points'] !== $b['total_points']) {
                return $b['total_points'] <=> $a['total_points'];
            }

            for ($place = 1; $place <= $maxPlace; $place++) {
                $aCount = count(array_filter($a['positions'], static fn (int $p): bool => $p === $place));
                $bCount = count(array_filter($b['positions'], static fn (int $p): bool => $p === $place));
                if ($aCount !== $bCount) {
                    return $bCount <=> $aCount;
                }
            }

            if ($a['sort_order'] !== $b['sort_order']) {
                return $a['sort_order'] <=> $b['sort_order'];
            }

            return strcmp($a['name'], $b['name']);
        })->values();

        $position = 1;
        foreach ($sorted as $item) {
            GeneralStanding::updateOrCreate(
                ['team_id' => $item['team_id']],
                [
                    'total_points' => $item['total_points'],
                    'discipline_breakdown' => $item['discipline_breakdown'],
                    'position' => $position,
                ]
            );
            $position++;
        }

        GeneralStanding::whereNotIn('team_id', $teams->pluck('id'))->delete();

        return GeneralStanding::with('team')->orderBy('position')->get();
    }

    /** @return Collection<int, DisciplineStanding> */
    private function recalculateTimedStandings(Discipline $discipline): Collection
    {
        $records = TimedRecord::where('discipline_id', $discipline->id)
            ->where('is_confirmed', true)
            ->where('official_time_seconds', '>', 0)
            ->orderBy('official_time_seconds')
            ->orderBy('id')
            ->get();

        TimedRecord::where('discipline_id', $discipline->id)->update(['rank_position' => null]);
        DisciplineStanding::where('discipline_id', $discipline->id)->delete();

        $position = 1;
        foreach ($records as $record) {
            $record->update(['rank_position' => $position]);
            DisciplineStanding::create([
                'discipline_id' => $discipline->id,
                'team_id' => $record->team_id,
                'played' => 1,
                'won' => $position === 1 ? 1 : 0,
                'drawn' => 0,
                'lost' => $position === 1 ? 0 : 1,
                'points' => 0,
                'score_for' => (int) $record->official_time_seconds,
                'score_against' => (int) $record->penalty_seconds,
                'score_diff' => 0,
                'position' => $position,
                'tournament_points' => GlobalSetting::pointsForPlace($position),
            ]);
            $position++;
        }

        $this->recalculateGeneralStandings();

        return DisciplineStanding::where('discipline_id', $discipline->id)
            ->with('team')
            ->orderBy('position')
            ->get();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $sorted
     * @param  Collection<int, TournamentMatch>  $finalMatches
     * @return Collection<int, array<string, mixed>>
     */
    private function applyDefinitionMatches(Collection $sorted, Collection $finalMatches): Collection
    {
        $rows = $sorted->keyBy('team_id')->all();
        $orderedIds = $sorted->pluck('team_id')->values()->all();

        $final = $finalMatches->firstWhere('stage', 'final');
        if ($final && $final->winnerTeamId() && $final->loserTeamId()) {
            $winner = $final->winnerTeamId();
            $loser = $final->loserTeamId();
            $rest = array_values(array_diff($orderedIds, [$winner, $loser]));
            $orderedIds = array_merge([$winner, $loser], $rest);
        }

        $thirdPlace = $finalMatches->firstWhere('stage', 'third_place');
        if ($thirdPlace && $thirdPlace->winnerTeamId() && $thirdPlace->loserTeamId() && count($orderedIds) >= 4) {
            $third = $thirdPlace->winnerTeamId();
            $fourth = $thirdPlace->loserTeamId();
            $topTwo = array_slice($orderedIds, 0, 2);
            $others = array_values(array_diff($orderedIds, array_merge($topTwo, [$third, $fourth])));
            $orderedIds = array_merge($topTwo, [$third, $fourth], $others);
        }

        return collect($orderedIds)
            ->filter(static fn (int $id): bool => isset($rows[$id]))
            ->map(static fn (int $id): array => $rows[$id])
            ->values();
    }

    /** @param Collection<int, TournamentMatch> $matches */
    private function headToHead(Collection $matches, int $teamA, int $teamB): int
    {
        $direct = $matches->first(static fn (TournamentMatch $match): bool => ($match->home_team_id === $teamA && $match->away_team_id === $teamB)
            || ($match->home_team_id === $teamB && $match->away_team_id === $teamA));

        if (! $direct || ! $direct->winnerTeamId()) {
            return 0;
        }

        return $direct->winnerTeamId() === $teamA ? -1 : 1;
    }
}
