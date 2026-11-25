<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use App\Services\RosterValidationService;
use App\Services\StandingCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TeamAdminController extends Controller
{
    public function store(Request $request, StandingCalculatorService $standings): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'short_name' => ['required', 'string', 'max:40'],
            'code' => ['nullable', 'string', 'max:40', Rule::unique('teams', 'code')],
            'color' => ['nullable', 'string', 'max:20'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'manager_email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'manager_password' => ['nullable', 'string', 'min:8', 'max:100', 'required_with:manager_email'],
        ]);

        $code = filled($validated['code'] ?? null)
            ? Str::upper(Str::slug($validated['code'], '_'))
            : Str::upper(Str::slug($validated['short_name'], '_'));

        if (Team::where('code', $code)->exists()) {
            $code .= '_'.Str::upper(Str::random(3));
        }

        DB::transaction(function () use ($validated, $code): void {
            $team = Team::create([
                'name' => trim($validated['name']),
                'short_name' => trim($validated['short_name']),
                'code' => $code,
                'color' => ($validated['color'] ?? null) ?: '#3b5bdb',
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
                'is_locked' => false,
            ]);

            if (filled($validated['manager_email'] ?? null)) {
                User::create([
                    'name' => $team->short_name,
                    'email' => trim($validated['manager_email']),
                    'password' => Hash::make($validated['manager_password']),
                    'shareable_password' => $validated['manager_password'],
                    'role' => 'team_manager',
                    'team_id' => $team->id,
                ]);
            }
        });

        $standings->recalculateGeneralStandings();

        return back()->with('success', 'Equipo creado correctamente.');
    }

    public function update(Request $request, Team $team, StandingCalculatorService $standings): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'short_name' => ['required', 'string', 'max:40'],
            'color' => ['nullable', 'string', 'max:20'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $team->update([
            'name' => trim($validated['name']),
            'short_name' => trim($validated['short_name']),
            'color' => ($validated['color'] ?? null) ?: $team->color,
            'sort_order' => (int) ($validated['sort_order'] ?? $team->sort_order),
        ]);

        $standings->recalculateGeneralStandings();

        return back()->with('success', 'Equipo actualizado.');
    }

    public function destroy(Team $team, StandingCalculatorService $standings): RedirectResponse
    {
        $team->delete();
        $standings->recalculateGeneralStandings();

        return back()->with('success', 'Equipo eliminado.');
    }

    public function toggleLock(Request $request, Team $team, RosterValidationService $validation): RedirectResponse
    {
        if (! $team->is_locked && ! $request->boolean('force')) {
            $validation->validateTeamForLock($team);
        }

        $team->update(['is_locked' => ! $team->is_locked]);

        return back()->with('success', $team->is_locked ? 'Inscripción del equipo cerrada.' : 'Inscripción del equipo reabierta.');
    }
}
