<?php

namespace App\Http\Controllers;

use App\Models\Discipline;
use App\Models\GlobalSetting;
use App\Models\Participant;
use App\Models\Roster;
use App\Models\Team;
use App\Services\MediaStorageService;
use App\Services\RosterValidationService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class TeamController extends Controller
{
    public function __construct(
        private readonly MediaStorageService $mediaStorage,
        private readonly RosterValidationService $rosterValidation,
    ) {}

    public function index(): View
    {
        $teams = Team::orderBy('sort_order')
            ->orderBy('name')
            ->withCount(['rosters as active_participants_count' => function ($query): void {
                $query->selectRaw('count(distinct participant_id)');
            }])
            ->get();

        $disciplinesCount = Discipline::count();

        return view('public.teams', compact('teams', 'disciplinesCount'));
    }

    public function show(Request $request, Team $team): View
    {
        $viewer = $request->user();
        $disciplines = Discipline::orderBy('sort_order')->orderBy('id')->get();
        $rostersByDiscipline = Roster::where('team_id', $team->id)
            ->with('participant')
            ->orderByDesc('is_starter')
            ->orderBy('id')
            ->get()
            ->groupBy('discipline_id');

        $compliance = [];
        foreach ($disciplines as $discipline) {
            $compliance[$discipline->id] = $this->rosterValidation->getRosterCompliance(
                $team,
                $discipline,
                $rostersByDiscipline->get($discipline->id, collect())
            );
        }

        $isOperator = $viewer?->isOperator() ?? false;
        $canManage = $viewer?->canManageTeam($team->id) ?? false;
        $canViewPrivate = $viewer?->canViewPrivateTeam($team->id) ?? false;
        $isTeamLocked = $this->rosterValidation->isTeamRegistrationLocked($team);
        $registrationCount = Roster::where('team_id', $team->id)->count();
        $maxRegistrationsPerTeam = GlobalSetting::maxRegistrationsPerTeam();
        $requireAuthForImages = GlobalSetting::requireAuthForImages();
        $documentLabel = GlobalSetting::participantDocumentLabel();

        return view('public.team', compact(
            'team',
            'disciplines',
            'rostersByDiscipline',
            'compliance',
            'isOperator',
            'canManage',
            'canViewPrivate',
            'isTeamLocked',
            'registrationCount',
            'maxRegistrationsPerTeam',
            'requireAuthForImages',
            'documentLabel',
        ));
    }

    public function photo(Request $request, Participant $participant): Response
    {
        $requireAuth = GlobalSetting::requireAuthForImages();
        if ($requireAuth && ! $request->user()) {
            return redirect()->guest(route('login'));
        }

        abort_unless($participant->photo_path, 404);

        return $this->mediaStorage->inlineResponse(
            $participant->photo_path,
            ['image/jpeg', 'image/png', 'image/webp'],
            $requireAuth,
            MediaStorageService::IMAGE_VARIANT_PROFILE
        );
    }

    public function document(Request $request, Participant $participant): Response
    {
        abort_unless($request->user()?->canViewPrivateTeam((int) $participant->team_id), 403);
        abort_unless($participant->document_path, 404);

        return $this->mediaStorage->privateDownloadResponse(
            $participant->document_path,
            ['application/pdf', 'image/jpeg', 'image/png', 'image/webp']
        );
    }
}
