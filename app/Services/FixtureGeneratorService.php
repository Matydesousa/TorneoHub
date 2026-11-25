<?php

namespace App\Services;

use App\Models\Discipline;
use App\Models\Team;
use App\Models\TournamentMatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FixtureGeneratorService
{
    public function generateRoundRobin(Discipline $discipline, bool $replaceUnplayed = false): int
    {
        if ($discipline->isTimedTrial()) {
            throw ValidationException::withMessages([
                'fixture' => 'Las pruebas cronometradas no utilizan cruces de encuentros.',
            ]);
        }

        if ($discipline->isClosed()) {
            throw ValidationException::withMessages([
                'fixture' => 'La disciplina ya está finalizada. Reabrila antes de modificar su fixture.',
            ]);
        }

        $teams = Team::orderBy('sort_order')->orderBy('id')->pluck('id')->values()->all();
        if (count($teams) < 2) {
            throw ValidationException::withMessages([
                'fixture' => 'Se necesitan al menos dos equipos registrados para generar el fixture.',
            ]);
        }

        $hasCompleted = $discipline->matches()->where('status', 'completed')->exists();
        if ($hasCompleted) {
            throw ValidationException::withMessages([
                'fixture' => 'Ya existen encuentros finalizados en esta disciplina. No se puede regenerar el fixture automáticamente.',
            ]);
        }

        $existingCount = $discipline->matches()->where('stage', 'qualifying')->count();
        if ($existingCount > 0 && ! $replaceUnplayed) {
            throw ValidationException::withMessages([
                'fixture' => 'La disciplina ya tiene encuentros clasificatorios cargados. Activá la opción de reemplazar si deseás regenerarlos.',
            ]);
        }

        // Circle method (Berger algorithm) supporting both even and odd team counts.
        $slots = $teams;
        if (count($slots) % 2 !== 0) {
            $slots[] = null;
        }

        $slotCount = count($slots);
        $roundsCount = $slotCount - 1;
        $half = intdiv($slotCount, 2);
        $fixed = $slots[0];
        $rotating = array_slice($slots, 1);

        $created = 0;

        DB::transaction(function () use ($discipline, $replaceUnplayed, $roundsCount, $half, $fixed, $rotating, $slotCount, $teams, &$created): void {
            if ($replaceUnplayed) {
                $discipline->matches()->where('status', '!=', 'completed')->delete();
            }

            $currentRotating = $rotating;
            for ($round = 1; $round <= $roundsCount; $round++) {
                $ring = array_merge([$fixed], $currentRotating);
                for ($i = 0; $i < $half; $i++) {
                    $home = $ring[$i];
                    $away = $ring[$slotCount - 1 - $i];
                    if ($home === null || $away === null) {
                        continue;
                    }

                    if ($round % 2 === 0 && $i === 0) {
                        [$home, $away] = [$away, $home];
                    }

                    TournamentMatch::create([
                        'discipline_id' => $discipline->id,
                        'home_team_id' => $home,
                        'away_team_id' => $away,
                        'round' => $round,
                        'stage' => 'qualifying',
                        'location' => $discipline->location,
                        'status' => 'scheduled',
                        'is_confirmed' => true,
                    ]);
                    $created++;
                }

                $last = array_pop($currentRotating);
                array_unshift($currentRotating, $last);
            }

            $scoring = $discipline->scoringRules();
            if ($scoring['has_third_place'] && count($teams) >= 4) {
                TournamentMatch::create([
                    'discipline_id' => $discipline->id,
                    'round' => $roundsCount + 1,
                    'stage' => 'third_place',
                    'location' => $discipline->location,
                    'status' => 'scheduled',
                    'is_confirmed' => false,
                ]);
                $created++;
            }

            if ($scoring['has_final']) {
                TournamentMatch::create([
                    'discipline_id' => $discipline->id,
                    'round' => $roundsCount + 1,
                    'stage' => 'final',
                    'location' => $discipline->location,
                    'status' => 'scheduled',
                    'is_confirmed' => false,
                ]);
                $created++;
            }
        });

        return $created;
    }
}
