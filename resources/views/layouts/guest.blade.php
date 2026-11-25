@php
    $themeCss = app(\App\Services\ThemeService::class)->cssVariables();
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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>:root { {!! $themeCss !!} }</style>
</head>
<body class="portal-page th-surface flex min-h-screen flex-col items-center justify-center px-4 py-10 font-sans text-slate-800 antialiased">
    <div class="mb-6 text-center">
        <a href="{{ route('public.home') }}" class="inline-flex items-center gap-3 text-left">
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-md">
                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8m-4-4v4m-5-9a5 5 0 0 0 10 0V4H7v8Zm10-7h2a2 2 0 0 1 0 4h-2M7 5H5a2 2 0 0 0 0 4h2" />
                </svg>
            </span>
            <span>
                <span class="block text-xl font-extrabold tracking-tight text-slate-900">{{ $tournamentTitle }}</span>
                <span class="block text-xs font-medium text-slate-500">{{ $organizationName }}</span>
            </span>
        </a>
    </div>
    <main class="th-card w-full max-w-md overflow-hidden border border-slate-200/80 bg-white shadow-md">
        <div class="h-1.5 w-full bg-gradient-to-r from-brand-500 via-brand-600 to-accent-500"></div>
        <div class="p-6 sm:p-8">
            {{ $slot }}
        </div>
    </main>
</body>
</html>
