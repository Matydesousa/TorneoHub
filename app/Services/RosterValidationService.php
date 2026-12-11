<?php

namespace App\Services;

use App\Models\Discipline;
use App\Models\GlobalSetting;
use App\Models\Participant;
use App\Models\Roster;
use App\Models\Team;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class RosterValidationService
{
    public function __construct(private readonly MediaStorageService $mediaStorage) {}

    public function isTeamRegistrationLocked(Team $team): bool
    {
        $deadline = GlobalSetting::registrationDeadline();

        return $team->is_locked || ($deadline !== null && now()->greaterThanOrEqualTo($deadline));
    }

    public function isDisciplineEditableForManager(Team $team, Discipline $discipline): bool
    {
        return ! $this->isTeamRegistrationLocked($team)
            && ! $discipline->is_roster_locked
            && ! $discipline->isClosed();
    }

    /** @return array<string, mixed> */
    public function getRosterCompliance(Team $team, Discipline $discipline, ?Collection $entries = null): array
    {
        $entries ??= Roster::where('team_id', $team->id)
            ->where('discipline_id', $discipline->id)
            ->with('participant')
            ->get();

        $rules = $discipline->rosterRules();
        $starters = $entries->where('is_starter', true);
        $substitutes = $entries->where('is_starter', false);
        $participants = $entries->pluck('participant')->filter();

        $errors = [];

        if ($starters->count() < $rules['min_starters']) {
            $errors[] = 'Se requieren al menos '.$rules['min_starters'].' titulares (actualmente '.$starters->count().').';
        }
        if ($starters->count() > $rules['max_starters']) {
            $errors[] = 'El máximo de titulares es '.$rules['max_starters'].' (actualmente '.$starters->count().').';
        }
        if ($substitutes->count() < $rules['min_substitutes']) {
            $errors[] = 'Se requieren al menos '.$rules['min_substitutes'].' suplentes (actualmente '.$substitutes->count().').';
        }
        if ($substitutes->count() > $rules['max_substitutes']) {
            $errors[] = 'El máximo de suplentes es '.$rules['max_substitutes'].' (actualmente '.$substitutes->count().').';
        }

        $femaleStarters = $starters->filter(static fn (Roster $entry): bool => $entry->participant?->gender === 'F')->count();
        $maleStarters = $starters->filter(static fn (Roster $entry): bool => $entry->participant?->gender === 'M')->count();

        if ($rules['min_female_starters'] > 0 && $femaleStarters < $rules['min_female_starters']) {
            $errors[] = 'Se requieren al menos '.$rules['min_female_starters'].' participante(s) femenina(s) entre titulares (actualmente '.$femaleStarters.').';
        }
        if ($rules['min_male_starters'] > 0 && $maleStarters < $rules['min_male_starters']) {
            $errors[] = 'Se requieren al menos '.$rules['min_male_starters'].' participante(s) masculino(s) entre titulares (actualmente '.$maleStarters.').';
        }

        foreach ($rules['required_roles'] as $requiredRole) {
            $hasRole = $starters->contains(static fn (Roster $entry): bool => mb_strtolower(trim((string) $entry->role_position)) === mb_strtolower($requiredRole));
            if (! $hasRole) {
                $errors[] = 'Falta asignar la función obligatoria entre titulares: '.$requiredRole.'.';
            }
        }

        if ($rules['min_age'] !== null || $rules['max_age'] !== null) {
            $missingBirthDate = $participants->filter(static fn (Participant $participant): bool => $participant->birth_date === null)->count();
            if ($missingBirthDate > 0) {
                $errors[] = $missingBirthDate.' participante(s) sin fecha de nacimiento cargada (necesaria para validar la edad).';
            }

            if ($rules['min_age'] !== null) {
                $underAge = $participants->filter(static fn (Participant $participant): bool => $participant->birth_date !== null && $participant->birth_date->age < $rules['min_age'])->count();
                if ($underAge > 0) {
                    $errors[] = $underAge.' participante(s) no alcanzan la edad mínima de '.$rules['min_age'].' años.';
                }
            }

            if ($rules['max_age'] !== null) {
                $overAge = $participants->filter(static fn (Participant $participant): bool => $participant->birth_date !== null && $participant->birth_date->age > $rules['max_age'])->count();
                if ($overAge > 0) {
                    $errors[] = $overAge.' participante(s) superan la edad máxima de '.$rules['max_age'].' años.';
                }
            }
        }

        if ($rules['allowed_categories'] !== []) {
            $allowedLower = array_map(static fn (string $cat): string => mb_strtolower($cat), $rules['allowed_categories']);
            $invalidCategories = $participants->filter(static function (Participant $participant) use ($allowedLower): bool {
                $cat = mb_strtolower(trim((string) $participant->category));

                return $cat === '' || ! in_array($cat, $allowedLower, true);
            })->count();

            if ($invalidCategories > 0) {
                $errors[] = $invalidCategories.' participante(s) no tienen una categoría válida ('.implode(', ', $rules['allowed_categories']).').';
            }
        }

        foreach ($rules['category_quotas'] as $quota) {
            $targetLower = mb_strtolower($quota['category']);
            $count = $starters->filter(static fn (Roster $entry): bool => mb_strtolower(trim((string) $entry->participant?->category)) === $targetLower)->count();

            if ($quota['min'] !== null && $count < $quota['min']) {
                $errors[] = 'Se requieren al menos '.$quota['min'].' titular(es) de categoría '.$quota['category'].' (actualmente '.$count.').';
            }
            if ($quota['max'] !== null && $count > $quota['max']) {
                $errors[] = 'El máximo de titulares de categoría '.$quota['category'].' es '.$quota['max'].' (actualmente '.$count.').';
            }
        }

        if ($rules['require_photo']) {
            $missingPhotos = $participants->filter(fn (Participant $participant): bool => ! $this->mediaStorage->hasReference($participant->photo_path))->count();
            if ($missingPhotos > 0) {
                $errors[] = $missingPhotos.' participante(s) sin foto de perfil cargada.';
            }
        }

        $requireDocument = $rules['require_document'] || GlobalSetting::requireParticipantDocument();
        $documentLabel = GlobalSetting::participantDocumentLabel();
        if ($requireDocument) {
            $missingDocs = $participants->filter(fn (Participant $participant): bool => ! $this->mediaStorage->hasReference($participant->document_path))->count();
            if ($missingDocs > 0) {
                $errors[] = $missingDocs.' participante(s) sin '.$documentLabel.' adjunto.';
            }

            $unapproved = $participants->filter(static fn (Participant $participant): bool => $participant->document_status !== 'approved')->count();
            if ($unapproved > 0) {
                $errors[] = $unapproved.' participante(s) con '.$documentLabel.' pendiente de aprobación por la organización.';
            }
        }

        $maxPerTeam = GlobalSetting::maxRegistrationsPerTeam();
        if ($maxPerTeam !== null) {
            $teamTotal = $team->rosters()->count();
            if ($teamTotal > $maxPerTeam) {
                $errors[] = 'El equipo supera el máximo general de '.$maxPerTeam.' inscripciones (actualmente '.$teamTotal.').';
            }
        }

        return [
            'total' => $entries->count(),
            'starters' => $starters->count(),
            'substitutes' => $substitutes->count(),
            'female_starters' => $femaleStarters,
            'male_starters' => $maleStarters,
            'approved' => $participants->where('document_status', 'approved')->count(),
            'pending' => $participants->where('document_status', 'pending')->count(),
            'rejected' => $participants->where('document_status', 'rejected')->count(),
            'require_document' => $requireDocument,
            'rules' => $rules,
            'is_compliant' => $errors === [],
            'errors' => $errors,
        ];
    }

    public function validateTeamForLock(Team $team): void
    {
        $errors = [];

        foreach (Discipline::orderBy('sort_order')->orderBy('id')->get() as $discipline) {
            $state = $this->getRosterCompliance($team, $discipline);
            foreach ($state['errors'] as $error) {
                $errors[] = $discipline->name.': '.$error;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['team_lock' => $errors]);
        }
    }
}
