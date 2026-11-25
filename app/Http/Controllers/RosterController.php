<?php

namespace App\Http\Controllers;

use App\Models\Discipline;
use App\Models\GlobalSetting;
use App\Models\Participant;
use App\Models\Roster;
use App\Models\Team;
use App\Services\MediaStorageService;
use App\Services\RosterValidationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RosterController extends Controller
{
    public function __construct(
        private readonly MediaStorageService $mediaStorage,
        private readonly RosterValidationService $rosterValidation,
    ) {}

    public function enroll(Request $request, Team $team, Discipline $discipline): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageTeam($team->id), 403);

        if (! $user->isOperator() && ! $this->rosterValidation->isDisciplineEditableForManager($team, $discipline)) {
            return back()->withErrors(['roster' => 'La inscripción para esta disciplina o equipo se encuentra cerrada.']);
        }

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'document_number' => ['nullable', 'string', 'max:40'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'in:F,M,X'],
            'category' => ['nullable', 'string', 'max:80'],
            'observations' => ['nullable', 'string', 'max:1000'],
            'is_starter' => ['required', 'boolean'],
            'jersey_number' => ['nullable', 'integer', 'min:0', 'max:999'],
            'role_position' => ['nullable', 'string', 'max:80'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $maxPerTeam = GlobalSetting::maxRegistrationsPerTeam();
        if ($maxPerTeam !== null && $team->rosters()->count() >= $maxPerTeam) {
            return back()->withErrors(['roster' => 'El equipo alcanzó el máximo de '.$maxPerTeam.' inscripciones activas.'])->withInput();
        }

        $uploadedPaths = [];
        try {
            $newPhotoPath = null;
            if ($request->hasFile('photo')) {
                $newPhotoPath = $this->mediaStorage->storeProfilePhoto($request->file('photo'));
                $uploadedPaths[] = $newPhotoPath;
            }

            $newDocumentPath = null;
            if ($request->hasFile('document')) {
                $newDocumentPath = $this->mediaStorage->store($request->file('document'), 'documents/participants', true);
                $uploadedPaths[] = $newDocumentPath;
            }

            $oldFilesToDelete = [];

            DB::transaction(function () use ($team, $discipline, $validated, $newPhotoPath, $newDocumentPath, &$oldFilesToDelete): void {
                $docNumber = isset($validated['document_number']) && trim($validated['document_number']) !== ''
                    ? trim($validated['document_number'])
                    : null;

                $participant = $docNumber !== null
                    ? Participant::where('team_id', $team->id)->where('document_number', $docNumber)->first()
                    : null;

                if ($participant) {
                    $alreadyInDiscipline = Roster::where('discipline_id', $discipline->id)
                        ->where('participant_id', $participant->id)
                        ->exists();
                    if ($alreadyInDiscipline) {
                        throw ValidationException::withMessages(['roster' => 'Esta persona ya está inscripta en '.$discipline->name.'.']);
                    }

                    if ($newPhotoPath && $participant->photo_path) {
                        $oldFilesToDelete[] = $participant->photo_path;
                    }
                    if ($newDocumentPath && $participant->document_path) {
                        $oldFilesToDelete[] = $participant->document_path;
                    }

                    $participant->update([
                        'first_name' => trim($validated['first_name']),
                        'last_name' => trim($validated['last_name']),
                        'birth_date' => $validated['birth_date'] ?? $participant->birth_date,
                        'gender' => $validated['gender'] ?? $participant->gender,
                        'category' => $validated['category'] ?? $participant->category,
                        'observations' => $validated['observations'] ?? $participant->observations,
                        'photo_path' => $newPhotoPath ?? $participant->photo_path,
                        'document_path' => $newDocumentPath ?? $participant->document_path,
                        'document_status' => $newDocumentPath ? 'pending' : $participant->document_status,
                    ]);
                } else {
                    $participant = Participant::create([
                        'team_id' => $team->id,
                        'document_number' => $docNumber,
                        'first_name' => trim($validated['first_name']),
                        'last_name' => trim($validated['last_name']),
                        'birth_date' => $validated['birth_date'] ?? null,
                        'gender' => $validated['gender'] ?? null,
                        'category' => $validated['category'] ?? null,
                        'observations' => $validated['observations'] ?? null,
                        'photo_path' => $newPhotoPath,
                        'document_path' => $newDocumentPath,
                        'document_status' => 'pending',
                    ]);
                }

                Roster::create([
                    'discipline_id' => $discipline->id,
                    'team_id' => $team->id,
                    'participant_id' => $participant->id,
                    'is_starter' => (bool) $validated['is_starter'],
                    'jersey_number' => $validated['jersey_number'] ?? null,
                    'role_position' => isset($validated['role_position']) && trim($validated['role_position']) !== ''
                        ? trim($validated['role_position'])
                        : null,
                ]);
            });

            foreach ($oldFilesToDelete as $oldPath) {
                $this->mediaStorage->delete($oldPath);
            }
        } catch (\Throwable $exception) {
            foreach ($uploadedPaths as $path) {
                $this->mediaStorage->delete($path);
            }

            throw $exception;
        }

        return redirect()->route('public.team', $team)->with('success', 'Participante inscripto en '.$discipline->name.'.');
    }

    public function update(Request $request, Participant $participant): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageTeam((int) $participant->team_id), 403);

        $team = $participant->team;
        $disciplineId = $request->integer('discipline_id');
        $discipline = $disciplineId ? Discipline::find($disciplineId) : null;

        if (! $user->isOperator() && $this->rosterValidation->isTeamRegistrationLocked($team)) {
            return back()->withErrors(['roster' => 'La inscripción de este equipo está cerrada.']);
        }

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'document_number' => ['nullable', 'string', 'max:40'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'in:F,M,X'],
            'category' => ['nullable', 'string', 'max:80'],
            'observations' => ['nullable', 'string', 'max:1000'],
            'is_starter' => ['nullable', 'boolean'],
            'jersey_number' => ['nullable', 'integer', 'min:0', 'max:999'],
            'role_position' => ['nullable', 'string', 'max:80'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $uploadedPaths = [];
        try {
            $newPhotoPath = null;
            if ($request->hasFile('photo')) {
                $newPhotoPath = $this->mediaStorage->storeProfilePhoto($request->file('photo'));
                $uploadedPaths[] = $newPhotoPath;
            }

            $newDocumentPath = null;
            if ($request->hasFile('document')) {
                $newDocumentPath = $this->mediaStorage->store($request->file('document'), 'documents/participants', true);
                $uploadedPaths[] = $newDocumentPath;
            }

            $oldPhoto = $newPhotoPath ? $participant->photo_path : null;
            $oldDocument = $newDocumentPath ? $participant->document_path : null;

            DB::transaction(function () use ($participant, $discipline, $user, $validated, $newPhotoPath, $newDocumentPath): void {
                $docNumber = isset($validated['document_number']) && trim($validated['document_number']) !== ''
                    ? trim($validated['document_number'])
                    : null;

                $data = [
                    'first_name' => trim($validated['first_name']),
                    'last_name' => trim($validated['last_name']),
                    'document_number' => $docNumber,
                    'birth_date' => $validated['birth_date'] ?? null,
                    'gender' => $validated['gender'] ?? null,
                    'category' => $validated['category'] ?? null,
                    'observations' => $validated['observations'] ?? null,
                ];

                if ($newPhotoPath) {
                    $data['photo_path'] = $newPhotoPath;
                }
                if ($newDocumentPath) {
                    $data['document_path'] = $newDocumentPath;
                    if (! $user->isOperator()) {
                        $data['document_status'] = 'pending';
                    }
                }

                $participant->update($data);

                if ($discipline && array_key_exists('is_starter', $validated)) {
                    Roster::where('discipline_id', $discipline->id)
                        ->where('participant_id', $participant->id)
                        ->update([
                            'is_starter' => (bool) $validated['is_starter'],
                            'jersey_number' => $validated['jersey_number'] ?? null,
                            'role_position' => isset($validated['role_position']) && trim($validated['role_position']) !== ''
                                ? trim($validated['role_position'])
                                : null,
                        ]);
                }
            });

            if ($oldPhoto) {
                $this->mediaStorage->delete($oldPhoto);
            }
            if ($oldDocument) {
                $this->mediaStorage->delete($oldDocument);
            }
        } catch (\Throwable $exception) {
            foreach ($uploadedPaths as $path) {
                $this->mediaStorage->delete($path);
            }

            throw $exception;
        }

        return back()->with('success', 'Datos del participante actualizados.');
    }

    public function remove(Request $request, Team $team, Discipline $discipline, Participant $participant): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageTeam($team->id), 403);

        if (! $user->isOperator() && ! $this->rosterValidation->isDisciplineEditableForManager($team, $discipline)) {
            return back()->withErrors(['roster' => 'No es posible retirar participantes mientras la inscripción esté cerrada.']);
        }

        Roster::where('team_id', $team->id)
            ->where('discipline_id', $discipline->id)
            ->where('participant_id', $participant->id)
            ->delete();

        return back()->with('success', 'Participante retirado de '.$discipline->name.'.');
    }

    public function validateList(Request $request, Team $team, Discipline $discipline): RedirectResponse
    {
        abort_unless($request->user()->canManageTeam($team->id), 403);

        $compliance = $this->rosterValidation->getRosterCompliance($team, $discipline);
        if (! $compliance['is_compliant']) {
            return back()->withErrors(['roster' => $compliance['errors']]);
        }

        return back()->with('success', 'El plantel de '.$discipline->name.' cumple con todas las reglas configuradas.');
    }

    public function reviewDocument(Request $request, Participant $participant): RedirectResponse
    {
        $validated = $request->validate([
            'document_status' => ['required', 'in:pending,approved,rejected'],
            'document_notes' => ['nullable', 'string', 'max:1000', 'required_if:document_status,rejected'],
        ]);

        $participant->update([
            'document_status' => $validated['document_status'],
            'document_notes' => isset($validated['document_notes']) && trim($validated['document_notes']) !== ''
                ? trim($validated['document_notes'])
                : null,
        ]);

        return back()->with('success', 'Estado documental actualizado para '.$participant->fullName().'.');
    }
}
