<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class PasswordResetLinkController extends Controller
{
    public function create(): RedirectResponse
    {
        return redirect()->route('login')->with('status', 'Si necesitás cambiar tu contraseña, contactá al administrador del torneo.');
    }

    public function store(): never
    {
        abort(403);
    }
}
