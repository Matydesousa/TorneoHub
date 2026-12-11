<?php

namespace App\Http\Controllers;

use App\Models\Discipline;
use App\Models\GeneralStanding;
use App\Models\GlobalSetting;
use App\Models\Publication;
use App\Models\Roster;
use App\Models\Team;
use App\Models\TimedRecord;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function index(): View
    {
        $teams = Team::orderBy('sort_order')->orderBy('id')->get();
        $generalStandings = GeneralStanding::with('team')->orderBy('position')->get();
        $publications = Publication::with(['user.team', 'mediaItems'])
            ->latest('id')
            ->paginate(10);

        $viewer = auth()->user();
        $showPublications = GlobalSetting::showPublications();
        $allowTeamPublications = GlobalSetting::allowTeamPublications();
        $showGeneralStandings = GlobalSetting::showGeneralStandings();
        $canPublish = $viewer !== null && $showPublications && ($viewer->isOperator() || $allowTeamPublications);
        $isOperator = $viewer?->isOperator() ?? false;
        $requireAuthForImages = GlobalSetting::requireAuthForImages();
        $publicationVideosPaused = GlobalSetting::publicationVideosPaused();
        $closedDisciplinesCount = Discipline::where('status', 'closed')->count();
        $totalDisciplinesCount = Discipline::count();
        $tournamentLocation = GlobalSetting::tournamentLocation();
        $teamLabelSingular = GlobalSetting::teamLabelSingular();
        $teamLabelPlural = GlobalSetting::teamLabelPlural();

        return view('public.index', compact(
            'teams',
            'generalStandings',
            'publications',
            'canPublish',
            'isOperator',
            'requireAuthForImages',
            'publicationVideosPaused',
            'closedDisciplinesCount',
            'totalDisciplinesCount',
            'showPublications',
            'allowTeamPublications',
            'showGeneralStandings',
            'tournamentLocation',
            'teamLabelSingular',
            'teamLabelPlural',
        ));
    }

    public function standings(): View
    {
        $teams = Team::orderBy('sort_order')->orderBy('id')->get();
        $disciplines = Discipline::with(['standings.team'])->orderBy('sort_order')->orderBy('id')->get();
        $generalStandings = GeneralStanding::with('team')->orderBy('position')->get();
        $showGeneralStandings = GlobalSetting::showGeneralStandings();

        return view('public.standings', compact('teams', 'disciplines', 'generalStandings', 'showGeneralStandings'));
    }

    public function fixture(Request $request): View
    {
        $disciplines = Discipline::orderBy('sort_order')->orderBy('id')->get();
        $teams = Team::orderBy('sort_order')->orderBy('id')->get();
        $selectedSlug = $request->string('disciplina')->toString();

        $activeDiscipline = $disciplines->firstWhere('slug', $selectedSlug) ?? $disciplines->first();
        $matches = collect();
        $timedRecords = collect();
        $standings = collect();
        $fixtureRosters = collect();

        if ($activeDiscipline) {
            $standings = $activeDiscipline->standings()->with('team')->orderBy('position')->get();

            if ($activeDiscipline->isTimedTrial()) {
                $timedRecords = TimedRecord::where('discipline_id', $activeDiscipline->id)
                    ->get()
                    ->keyBy('team_id');
            } else {
                $matches = $activeDiscipline->matches()
                    ->with(['homeTeam', 'awayTeam', 'winnerTeam'])
                    ->orderByRaw("CASE stage WHEN 'qualifying' THEN 1 WHEN 'semifinal' THEN 2 WHEN 'third_place' THEN 3 WHEN 'final' THEN 4 ELSE 5 END")
                    ->orderBy('round')
                    ->orderBy('id')
                    ->get();
            }

            $fixtureRosters = Roster::where('discipline_id', $activeDiscipline->id)
                ->with('participant')
                ->orderByDesc('is_starter')
                ->orderBy('id')
                ->get()
                ->groupBy('team_id')
                ->map(static fn ($entries): array => [
                    'starters' => $entries->where('is_starter', true)->values(),
                    'substitutes' => $entries->where('is_starter', false)->values(),
                ]);
        }

        $viewer = auth()->user();
        $canManageFixture = $viewer?->isOperator() ?? false;
        $requireAuthForImages = GlobalSetting::requireAuthForImages();

        return view('public.fixture', compact(
            'disciplines',
            'teams',
            'activeDiscipline',
            'matches',
            'timedRecords',
            'standings',
            'fixtureRosters',
            'canManageFixture',
            'requireAuthForImages',
        ));
    }

    public function help(): View
    {
        $disciplines = Discipline::orderBy('sort_order')->orderBy('id')->get();
        $teamsCount = Team::count();
        $pointsScheme = GlobalSetting::generalPointsScheme();
        $requireAuthForImages = GlobalSetting::requireAuthForImages();
        $requireDocument = GlobalSetting::requireParticipantDocument();
        $documentLabel = GlobalSetting::participantDocumentLabel();
        $tournamentRulesSummary = GlobalSetting::tournamentRulesSummary();
        $tournamentLocation = GlobalSetting::tournamentLocation();
        $teamLabelSingular = GlobalSetting::teamLabelSingular();
        $teamLabelPlural = GlobalSetting::teamLabelPlural();
        $showGeneralStandings = GlobalSetting::showGeneralStandings();

        return view('public.help', compact(
            'disciplines',
            'teamsCount',
            'pointsScheme',
            'requireAuthForImages',
            'requireDocument',
            'documentLabel',
            'tournamentRulesSummary',
            'tournamentLocation',
            'teamLabelSingular',
            'teamLabelPlural',
            'showGeneralStandings',
        ));
    }
}
