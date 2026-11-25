@php
    $tournamentTitle = \App\Models\GlobalSetting::tournamentTitle();
    $organizationName = \App\Models\GlobalSetting::organizationName();
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Iniciar sesión · '.$tournamentTitle)</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="portal-page flex min-h-screen flex-col items-center justify-center bg-slate-100 px-4 py-8 font-sans text-slate-800 antialiased">
    <div class="mb-6 text-center">
        <a href="{{ route('public.home') }}" class="inline-flex items-center gap-3 text-left">
            <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-900 text-base font-black text-amber-400">
                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $tournamentTitle) ?: 'TH', 0, 3)) }}
            </span>
            <span>
                <span class="block text-xl font-bold text-brand-950">{{ $tournamentTitle }}</span>
                <span class="block text-xs text-slate-500">{{ $organizationName }}</span>
            </span>
        </a>
    </div>
    <main class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        {{ $slot }}
    </main>
</body>
</html>
