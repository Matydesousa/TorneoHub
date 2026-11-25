<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserAdminController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
            'role' => ['required', 'in:admin,organizer,team_manager'],
            'team_id' => ['nullable', 'exists:teams,id', 'required_if:role,team_manager'],
        ]);

        $team = ! empty($validated['team_id']) && $validated['role'] === 'team_manager'
            ? Team::find($validated['team_id'])
            : null;

        $displayName = match ($validated['role']) {
            'admin' => 'Administrador',
            'organizer' => 'Mesa de control',
            default => $team?->short_name ?? 'Equipo',
        };

        User::create([
            'name' => $displayName,
            'email' => trim($validated['email']),
            'password' => Hash::make($validated['password']),
            'shareable_password' => $validated['password'],
            'role' => $validated['role'],
            'team_id' => $team?->id,
        ]);

        return back()->with('success', 'Usuario creado correctamente.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'max:100', 'confirmed'],
            'role' => ['required', 'in:admin,organizer,team_manager'],
            'team_id' => ['nullable', 'exists:teams,id', 'required_if:role,team_manager'],
        ]);

        $actor = $request->user();
        if ((int) $actor->id === (int) $user->id && $validated['role'] !== 'admin') {
            return back()->withErrors(['role' => 'No podés quitarte el rol de administrador a vos mismo.']);
        }

        if ($user->isAdmin() && $validated['role'] !== 'admin' && User::where('role', 'admin')->count() <= 1) {
            return back()->withErrors(['role' => 'Debe quedar al menos un administrador activo en el sistema.']);
        }

        $team = ! empty($validated['team_id']) && $validated['role'] === 'team_manager'
            ? Team::find($validated['team_id'])
            : null;

        $data = [
            'name' => match ($validated['role']) {
                'admin' => 'Administrador',
                'organizer' => 'Mesa de control',
                default => $team?->short_name ?? 'Equipo',
            },
            'email' => trim($validated['email']),
            'role' => $validated['role'],
            'team_id' => $team?->id,
        ];

        if (filled($validated['password'] ?? null)) {
            $data['password'] = Hash::make($validated['password']);
            $data['shareable_password'] = $validated['password'];
        }

        $user->update($data);

        return back()->with('success', 'Usuario actualizado.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ((int) $request->user()->id === (int) $user->id) {
            return back()->withErrors(['user' => 'No podés eliminar tu propia cuenta mientras estás conectado.']);
        }

        if ($user->isAdmin() && User::where('role', 'admin')->count() <= 1) {
            return back()->withErrors(['user' => 'No podés eliminar al único administrador del sistema.']);
        }

        $user->delete();

        return back()->with('success', 'Usuario eliminado.');
    }
}
