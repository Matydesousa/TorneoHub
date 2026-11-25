<x-guest-layout>
    <h1 class="text-xl font-bold text-brand-950">Iniciar sesión</h1>
    <p class="mt-1 text-sm text-slate-500">Ingresá con tu cuenta de equipo, mesa de control o administración.</p>

    @if(session('status'))
        <div role="status" class="mt-4 rounded-lg border border-brand-200 bg-brand-50 p-3 text-sm text-brand-900">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="mt-5 space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Correo electrónico</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
            @error('email')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Contraseña</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
            @error('password')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="rounded border-slate-300 text-brand-700">
            <span>Recordar sesión</span>
        </label>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
            <a href="{{ route('public.home') }}" class="text-sm font-medium text-slate-600 hover:underline">← Volver al torneo</a>
            <button type="submit" class="rounded-lg bg-brand-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-950">Ingresar</button>
        </div>
    </form>
</x-guest-layout>
