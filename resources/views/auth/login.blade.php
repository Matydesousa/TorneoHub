<x-guest-layout>
    <h1 class="text-2xl font-bold text-brand-950">Iniciar sesión</h1>
    <p class="mt-2 text-sm leading-6 text-slate-500">Acceso para equipos, mesa de control y administración. El público puede consultar el torneo sin una cuenta.</p>

    @if(session('status'))
        <div role="status" class="mt-4 rounded-lg border border-brand-200 bg-brand-50 p-3 text-sm text-brand-900">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="mt-6 flex flex-col gap-4">
        @csrf
        <div>
            <label for="email" class="text-sm font-medium text-slate-700">Correo electrónico</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            @error('email')<p id="email-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password" class="text-sm font-medium text-slate-700">Contraseña</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            @error('password')<p id="password-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>

        <label class="flex min-h-11 items-center gap-3 text-sm text-slate-700">
            <input type="checkbox" name="remember" class="h-5 w-5 rounded border-slate-300 text-brand-700">
            <span>Recordarme</span>
        </label>

        <button type="submit" class="w-full rounded-lg bg-brand-800 px-4 py-3 text-sm font-semibold text-white hover:bg-brand-900">Ingresar</button>
    </form>

    <p class="mt-5 text-xs text-slate-500">Las cuentas son creadas por el administrador del torneo.</p>
    <p class="mt-2 text-sm text-slate-600">Si olvidaste tu contraseña, contactá al administrador del torneo.</p>
</x-guest-layout>
