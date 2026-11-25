@php
    $theme = app(\App\Services\ThemeService::class)->current();
    $themeCss = app(\App\Services\ThemeService::class)->cssVariables();
    $tournamentTitle = \App\Models\GlobalSetting::tournamentTitle();
    $tournamentSubtitle = \App\Models\GlobalSetting::tournamentSubtitle();
    $organizationName = \App\Models\GlobalSetting::organizationName();
    $impersonating = session()->has('impersonator_id');
    $headerStyle = $theme['header_style'];
    $isSolidHeader = $headerStyle === 'solid';
    $navItems = [
        ['route' => 'public.home', 'active' => 'public.home', 'label' => 'General'],
        ['route' => 'public.fixture', 'active' => 'public.fixture', 'label' => 'Fixture'],
        ['route' => 'public.teams', 'active' => 'public.teams|public.team', 'label' => 'Equipos'],
        ['route' => 'public.standings', 'active' => 'public.standings', 'label' => 'Posiciones'],
        ['route' => 'public.help', 'active' => 'public.help', 'label' => 'Ayuda'],
    ];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $tournamentTitle)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>:root { {!! $themeCss !!} }</style>
</head>
<body class="portal-page th-surface min-h-screen font-sans text-slate-800 antialiased">
    <a href="#contenido-principal" class="sr-only left-4 top-4 z-50 rounded-xl bg-white px-4 py-3 font-semibold text-slate-900 shadow-lg focus:fixed focus:not-sr-only">Saltar al contenido principal</a>

    @if($impersonating)
        <div class="border-b border-accent-400/50 bg-accent-100 px-4 py-2 text-xs text-accent-900">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2">
                <span>Estás operando temporalmente como <strong>{{ auth()->user()->accountLabel() }}</strong>.</span>
                <form method="POST" action="{{ route('impersonation.destroy') }}">
                    @csrf
                    <button class="rounded-lg bg-accent-500 px-3 py-1 font-semibold text-white hover:bg-accent-700">Volver a administrador</button>
                </form>
            </div>
        </div>
    @endif

    <header @class([
        'sticky top-0 z-30 transition-colors',
        'border-b border-slate-200/80 bg-white/85 backdrop-blur-md' => $headerStyle === 'glass',
        'bg-brand-700 text-white shadow-sm' => $isSolidHeader,
        'border-b border-slate-200 bg-white' => $headerStyle === 'minimal',
    ])>
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="flex min-h-[4.25rem] flex-wrap items-center justify-between gap-4 py-2.5">
                <a href="{{ route('public.home') }}" class="flex min-w-0 items-center gap-3">
                    <span @class([
                        'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl shadow-sm',
                        'bg-gradient-to-br from-brand-500 to-brand-700 text-white' => ! $isSolidHeader,
                        'bg-white/15 text-white ring-1 ring-white/25' => $isSolidHeader,
                    ])>
                        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8m-4-4v4m-5-9a5 5 0 0 0 10 0V4H7v8Zm10-7h2a2 2 0 0 1 0 4h-2M7 5H5a2 2 0 0 0 0 4h2" />
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span @class(['block truncate text-base font-extrabold tracking-tight sm:text-lg', 'text-slate-900' => ! $isSolidHeader, 'text-white' => $isSolidHeader])>{{ $tournamentTitle }}</span>
                        <span @class(['block truncate text-[11px] font-medium', 'text-slate-500' => ! $isSolidHeader, 'text-brand-100' => $isSolidHeader])>{{ $organizationName }} · {{ $tournamentSubtitle }}</span>
                    </span>
                </a>

                <nav aria-label="Navegación principal" class="order-3 flex w-full items-center gap-1 overflow-x-auto pb-1 lg:order-2 lg:w-auto lg:pb-0">
                    @foreach($navItems as $tab)
                        @php
                            $isCurrent = request()->routeIs(...explode('|', $tab['active']));
                        @endphp
                        <a href="{{ route($tab['route']) }}" @if($isCurrent) aria-current="page" @endif @class([
                            'whitespace-nowrap rounded-full px-3.5 py-2 text-xs font-semibold sm:text-sm',
                            'bg-brand-600 text-white shadow-sm' => $isCurrent && ! $isSolidHeader,
                            'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! $isCurrent && ! $isSolidHeader,
                            'bg-white text-brand-800 shadow-sm' => $isCurrent && $isSolidHeader,
                            'text-brand-100 hover:bg-white/15 hover:text-white' => ! $isCurrent && $isSolidHeader,
                        ])>{{ $tab['label'] }}</a>
                    @endforeach
                </nav>

                <div class="order-2 flex items-center gap-2 lg:order-3">
                    @auth
                        <div class="flex items-center gap-2">
                            <span @class([
                                'hidden rounded-full px-3 py-1 text-xs font-semibold sm:inline-flex',
                                'bg-brand-50 text-brand-800 ring-1 ring-brand-200' => ! $isSolidHeader,
                                'bg-white/15 text-white' => $isSolidHeader,
                            ])>{{ auth()->user()->accountLabel() }}</span>

                            @if(auth()->user()->isAdmin())
                                <a href="{{ route('admin.settings.index') }}" aria-label="Configuración del torneo" title="Configuración" @class([
                                    'inline-flex h-9 w-9 items-center justify-center rounded-full border transition',
                                    'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' => ! $isSolidHeader && ! request()->routeIs('admin.settings.*'),
                                    'border-brand-600 bg-brand-600 text-white' => ! $isSolidHeader && request()->routeIs('admin.settings.*'),
                                    'border-white/25 bg-white/15 text-white hover:bg-white/25' => $isSolidHeader,
                                ])>
                                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 0 0-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 0 0-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 0 0-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 0 0-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 0 0 1.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065Z"/><circle cx="12" cy="12" r="3"/></svg>
                                </a>
                                <a href="{{ route('admin.audit.index') }}" aria-label="Auditoría del sistema" title="Auditoría" @class([
                                    'inline-flex h-9 w-9 items-center justify-center rounded-full border transition',
                                    'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' => ! $isSolidHeader && ! request()->routeIs('admin.audit.*'),
                                    'border-brand-600 bg-brand-600 text-white' => ! $isSolidHeader && request()->routeIs('admin.audit.*'),
                                    'border-white/25 bg-white/15 text-white hover:bg-white/25' => $isSolidHeader,
                                ])>
                                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2"/></svg>
                                </a>
                            @endif

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button @class([
                                    'inline-flex h-9 items-center justify-center rounded-full px-3.5 text-xs font-semibold',
                                    'border border-slate-200 bg-white text-slate-700 hover:bg-slate-100' => ! $isSolidHeader,
                                    'border border-white/30 bg-white/10 text-white hover:bg-white/20' => $isSolidHeader,
                                ])>Salir</button>
                            </form>
                        </div>
                    @else
                        <a href="{{ route('login') }}" @class([
                            'inline-flex items-center rounded-full px-4 py-2 text-xs font-semibold shadow-sm sm:text-sm',
                            'bg-brand-600 text-white hover:bg-brand-700' => ! $isSolidHeader,
                            'bg-white text-brand-800 hover:bg-brand-50' => $isSolidHeader,
                        ])>Iniciar sesión</a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <main id="contenido-principal" tabindex="-1" class="mx-auto min-w-0 max-w-6xl px-4 py-8 sm:px-6">
        @if(session('success'))
            <div role="status" class="th-card mb-6 flex items-center gap-3 border border-brand-200 bg-brand-50/90 px-4 py-3 text-sm font-medium text-brand-900">
                <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-brand-600"></span>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(isset($errors) && $errors->any())
            <div role="alert" class="th-card mb-6 border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <p class="font-semibold">Por favor revisá los siguientes puntos:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="mx-auto mt-8 max-w-6xl border-t border-slate-200/80 px-6 py-6 text-xs text-slate-500">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span>{{ $organizationName }} · {{ $tournamentTitle }}</span>
            <span class="text-slate-400">Gestión configurable de torneos</span>
        </div>
    </footer>
</body>
</html>
