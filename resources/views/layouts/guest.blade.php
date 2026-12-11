@php
    $themeCss = app(\App\Services\ThemeService::class)->cssVariables();
    $tournamentTitle = \App\Models\GlobalSetting::tournamentTitle();
    $tournamentSubtitle = \App\Models\GlobalSetting::tournamentSubtitle();
    $organizationName = \App\Models\GlobalSetting::organizationName();
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Iniciar sesión · '.$tournamentTitle)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>:root { {!! $themeCss !!} }</style>
</head>
<body class="portal-page th-surface flex min-h-screen flex-col justify-between font-sans text-slate-800 antialiased">
    <div class="mx-auto w-full max-w-6xl px-4 pt-6 sm:px-6">
        <a href="{{ route('public.home') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-800 hover:underline">
            &larr; Volver a {{ $tournamentTitle }}
        </a>
    </div>

    <main class="flex flex-1 flex-col items-center justify-center px-4 py-8 sm:px-6">
        <div class="mb-6 text-center">
            <a href="{{ route('public.home') }}" class="inline-flex items-center gap-3 text-left">
                <x-brand-logo context="light" size="lg" />
                <span>
                    <span class="font-display block text-xl font-bold tracking-tight text-brand-950">{{ $tournamentTitle }}</span>
                    <span class="block text-xs font-medium text-slate-500">{{ $organizationName }} · {{ $tournamentSubtitle }}</span>
                </span>
            </a>
        </div>

        <div class="th-card w-full max-w-md overflow-hidden border border-slate-200/90 bg-white shadow-sm">
            <div class="h-1.5 w-full bg-gradient-to-r from-brand-600 via-brand-500 to-accent-400"></div>
            <div class="p-6 sm:p-8">
                {{ $slot }}
            </div>
        </div>
    </main>

    <footer class="mx-auto w-full max-w-6xl px-4 py-5 text-center text-xs text-slate-500 sm:px-6">
        {{ $organizationName }} · {{ $tournamentTitle }}
    </footer>
</body>
</html>
