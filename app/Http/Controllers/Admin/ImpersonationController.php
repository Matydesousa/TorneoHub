<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    public function store(Request $request, User $user): RedirectResponse
    {
        $admin = $request->user();
        abort_unless($admin && $admin->isAdmin(), 403);

        if ((int) $admin->id === (int) $user->id) {
            return back();
        }

        $request->session()->put('impersonator_id', $admin->id);
        $request->session()->put('impersonated_user_id', $user->id);
        Auth::guard('web')->login($user);

        return redirect()->route('public.home')->with('success', 'Ingresaste como '.$user->accountLabel().'.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $impersonatorId = $request->session()->get('impersonator_id');
        abort_unless($impersonatorId, 403);

        $admin = User::find($impersonatorId);
        abort_unless($admin && $admin->isAdmin(), 403);

        $request->session()->forget(['impersonator_id', 'impersonated_user_id']);
        Auth::guard('web')->login($admin);

        return redirect()->route('admin.settings.index')->with('success', 'Volviste a tu cuenta de administrador.');
    }
}
