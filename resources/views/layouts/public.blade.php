@php
    $theme = app(\App\Services\ThemeService::class)->current();
    $themeCss = app(\App\Services\ThemeService::class)->cssVariables();
    $tournamentTitle = \App\Models\GlobalSetting::tournamentTitle();
    $tournamentSubtitle = \App\Models\GlobalSetting::tournamentSubtitle();
    $organizationName = \App\Models\GlobalSetting::organizationName();
    $tournamentLocation = \App\Models\GlobalSetting::tournamentLocation();
    $teamLabelPlural = \App\Models\GlobalSetting::teamLabelPlural();
    $impersonating = session()->has('impersonator_id');
    $headerStyle = $theme['header_style'];
    $isSolidHeader = $headerStyle === 'solid';
    $navItems = [
        ['route' => 'public.home', 'active' => 'public.home', 'label' => 'General'],
        ['route' => 'public.fixture', 'active' => 'public.fixture', 'label' => 'Fixture'],
        ['route' => 'public.teams', 'active' => 'public.teams|public.team', 'label' => $teamLabelPlural],
        ['route' => 'public.standings', 'active' => 'public.standings', 'label' => 'Posiciones'],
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
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>:root { {!! $themeCss !!} }</style>
</head>
<body class="portal-page th-surface min-h-screen font-sans text-slate-800 antialiased">
    <a href="#contenido-principal" class="sr-only left-4 top-4 z-50 rounded-lg bg-white px-4 py-3 font-semibold text-brand-950 shadow-lg focus:fixed focus:not-sr-only focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">Saltar al contenido principal</a>

    @if($isSolidHeader)
        <header>
            <div class="bg-brand-900 text-white">
                <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6">
                    <a href="{{ route('public.home') }}" class="flex min-w-0 items-center gap-3">
                        <x-brand-logo context="dark" />
                        <span class="min-w-0">
                            <span class="font-display block truncate text-lg font-bold tracking-tight text-white">{{ $tournamentTitle }}</span>
                            <span class="block truncate text-xs text-brand-100">{{ $organizationName }} · {{ $tournamentSubtitle }}</span>
                        </span>
                    </a>

                    <div class="flex flex-wrap items-center gap-2">
                        @auth
                            <span class="rounded-lg bg-white/10 px-3 py-1.5 text-xs font-semibold text-brand-50 ring-1 ring-white/15">
                                {{ auth()->user()->accountLabel() }}
                            </span>
                            @if(auth()->user()->isAdmin())
                                <a href="{{ route('admin.settings.index') }}" aria-label="Configuración del torneo" title="Configuración" @if(request()->routeIs('admin.settings.*')) aria-current="page" @endif class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-brand-100 transition hover:bg-white/15 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-300 {{ request()->routeIs('admin.settings.*') ? 'bg-white/20 text-white' : '' }}">
                                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" class="h-5 w-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.592c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.245c.275.476.165 1.08-.258 1.43l-1.004.827c-.293.24-.438.613-.431.992a6.8 6.8 0 0 1 0 .255c-.007.378.138.75.43.99l1.005.828c.423.35.533.954.258 1.43l-1.296 2.245a1.125 1.125 0 0 1-1.37.49l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.6 6.6 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.592c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.063-.374-.313-.686-.645-.87a6.5 6.5 0 0 1-.22-.127c-.325-.196-.72-.257-1.075-.124l-1.217.456a1.125 1.125 0 0 1-1.37-.49L3.66 15.173a1.125 1.125 0 0 1 .258-1.43l1.004-.827c.293-.24.438-.613.431-.992a6.9 6.9 0 0 1 0-.255c.007-.378-.138-.75-.43-.99l-1.005-.828a1.125 1.125 0 0 1-.258-1.43L4.956 6.176a1.125 1.125 0 0 1 1.37-.49l1.217.456c.355.133.75.072 1.076-.124.072-.044.145-.087.22-.128.331-.183.581-.495.644-.869l.213-1.28Z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </a>
                                <a href="{{ route('admin.audit.index') }}" aria-label="Auditoría del sistema" title="Auditoría" @if(request()->routeIs('admin.audit.*')) aria-current="page" @endif class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-brand-100 transition hover:bg-white/15 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-300 {{ request()->routeIs('admin.audit.*') ? 'bg-white/20 text-white' : '' }}">
                                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" class="h-5 w-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H6a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-3M9 5V3h6v2M9 5h6M8 10h8M8 14h8M8 18h5"/>
                                    </svg>
                                </a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="inline-flex h-10 items-center justify-center rounded-lg border border-white/25 px-3.5 text-sm font-medium text-white hover:bg-white/15 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-300">Salir</button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center rounded-lg bg-white px-4 py-2 text-sm font-semibold text-brand-900 shadow-sm hover:bg-brand-50">Iniciar sesión</a>
                        @endauth
                    </div>
                </div>
            </div>

            <div class="border-b border-slate-200 bg-white">
                <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 sm:px-6">
                    <nav aria-label="Navegación principal" class="flex items-center gap-1 overflow-x-auto">
                        @foreach($navItems as $tab)
                            @php
                                $isCurrent = request()->routeIs(...explode('|', $tab['active']));
                            @endphp
                            <a href="{{ route($tab['route']) }}" @if($isCurrent) aria-current="page" @endif class="portal-nav-link whitespace-nowrap border-b-2 px-4 py-3 text-sm transition {{ $isCurrent ? 'border-brand-700 bg-brand-50/70 font-semibold text-brand-900' : 'border-transparent font-medium text-slate-600 hover:text-brand-900' }}">{{ $tab['label'] }}</a>
                        @endforeach
                    </nav>

                    <a href="{{ route('public.help') }}" @if(request()->routeIs('public.help*')) aria-current="page" @endif class="portal-nav-link inline-flex items-center gap-2 border-b-2 px-3 py-3 text-sm font-medium transition {{ request()->routeIs('public.help*') ? 'border-brand-700 bg-brand-50/70 font-semibold text-brand-900' : 'border-transparent text-slate-600 hover:text-brand-900' }}">
                        <span aria-hidden="true" class="inline-flex h-5 w-5 items-center justify-center rounded-full border border-current text-xs font-bold">?</span>
                        Ayuda
                    </a>
                </div>
            </div>
        </header>
    @else
        <header @class([
            'sticky top-0 z-30 transition-colors',
            'border-b border-slate-200/80 bg-white/85 backdrop-blur-md' => $headerStyle === 'glass',
            'border-b border-slate-200 bg-white' => $headerStyle === 'minimal',
        ])>
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="flex min-h-[4.25rem] flex-wrap items-center justify-between gap-4 py-2.5">
                    <a href="{{ route('public.home') }}" class="flex min-w-0 items-center gap-3">
                        <x-brand-logo context="light" size="sm" class="h-10 w-10 rounded-xl" />
                        <span class="min-w-0">
                            <span class="font-display block truncate text-base font-bold tracking-tight text-brand-950 sm:text-lg">{{ $tournamentTitle }}</span>
                            <span class="block truncate text-[11px] font-medium text-slate-500">{{ $organizationName }} · {{ $tournamentSubtitle }}</span>
                        </span>
                    </a>

                    <nav aria-label="Navegación principal" class="order-3 flex w-full items-center gap-1 overflow-x-auto pb-1 lg:order-2 lg:w-auto lg:pb-0">
                        @foreach($navItems as $tab)
                            @php
                                $isCurrent = request()->routeIs(...explode('|', $tab['active']));
                            @endphp
                            <a href="{{ route($tab['route']) }}" @if($isCurrent) aria-current="page" @endif @class([
                                'whitespace-nowrap rounded-lg px-3.5 py-2 text-xs font-semibold sm:text-sm',
                                'bg-brand-700 text-white shadow-sm' => $isCurrent,
                                'text-slate-600 hover:bg-brand-50 hover:text-brand-900' => ! $isCurrent,
                            ])>{{ $tab['label'] }}</a>
                        @endforeach
                        <a href="{{ route('public.help') }}" @if(request()->routeIs('public.help*')) aria-current="page" @endif @class([
                            'whitespace-nowrap rounded-lg px-3.5 py-2 text-xs font-semibold sm:text-sm',
                            'bg-brand-700 text-white shadow-sm' => request()->routeIs('public.help*'),
                            'text-slate-600 hover:bg-brand-50 hover:text-brand-900' => ! request()->routeIs('public.help*'),
                        ])>Ayuda</a>
                    </nav>

                    <div class="order-2 flex items-center gap-2 lg:order-3">
                        @auth
                            <div class="flex items-center gap-2">
                                <span class="hidden rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-800 ring-1 ring-brand-200 sm:inline-flex">{{ auth()->user()->accountLabel() }}</span>
                                @if(auth()->user()->isAdmin())
                                    <a href="{{ route('admin.settings.index') }}" aria-label="Configuración del torneo" title="Configuración" @if(request()->routeIs('admin.settings.*')) aria-current="page" @endif class="inline-flex h-10 w-10 items-center justify-center rounded-lg border transition {{ request()->routeIs('admin.settings.*') ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' }}">
                                        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 0 0-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 0 0-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 0 0-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 0 0-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 0 0 1.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </a>
                                    <a href="{{ route('admin.audit.index') }}" aria-label="Auditoría del sistema" title="Auditoría" @if(request()->routeIs('admin.audit.*')) aria-current="page" @endif class="inline-flex h-10 w-10 items-center justify-center rounded-lg border transition {{ request()->routeIs('admin.audit.*') ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' }}">
                                        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2"/></svg>
                                    </a>
                                @endif
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Salir</button>
                                </form>
                            </div>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center rounded-lg bg-brand-700 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-brand-800 sm:text-sm">Iniciar sesión</a>
                        @endauth
                    </div>
                </div>
            </div>
        </header>
    @endif

    <main id="contenido-principal" tabindex="-1" class="mx-auto min-w-0 max-w-6xl px-4 py-8 sm:px-6">
        @if($impersonating)
            <div role="status" class="th-card mb-5 flex flex-wrap items-center justify-between gap-3 border border-accent-200 bg-accent-50 p-4 text-sm text-accent-900">
                <p>Ingresaste como <strong>{{ auth()->user()->accountLabel() }}</strong> ({{ auth()->user()->email }}). Las acciones se guardan como esta cuenta.</p>
                <form method="POST" action="{{ route('impersonation.destroy') }}">
                    @csrf
                    <button class="rounded-lg bg-brand-800 px-4 py-2 font-semibold text-white hover:bg-brand-900">Volver a administrador</button>
                </form>
            </div>
        @endif

        @foreach(['success' => 'border-brand-200 bg-brand-50 text-brand-900', 'status' => 'border-brand-200 bg-brand-50 text-brand-900', 'error' => 'border-red-200 bg-red-50 text-red-800'] as $key => $style)
            @if(session($key))
                <div role="{{ $key === 'error' ? 'alert' : 'status' }}" class="th-card mb-5 border p-4 text-sm font-medium {{ $style }}">{{ __(session($key)) }}</div>
            @endif
        @endforeach

        @if(isset($errors) && $errors->any())
            <div id="errores-validacion" role="alert" tabindex="-1" class="th-card mb-5 border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <p class="font-semibold">Revisá estos datos:</p>
                <ul class="mt-1 list-disc space-y-1 pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="mx-auto mt-6 max-w-6xl border-t border-slate-200 px-6 py-6 text-xs text-slate-500">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span>{{ $organizationName }} · {{ $tournamentTitle }}@if($tournamentLocation) · {{ $tournamentLocation }}@endif</span>
            <span class="text-slate-400">Gestión configurable de torneos</span>
        </div>
    </footer>

    @if(isset($errors) && $errors->any())
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const firstInvalidField = document.querySelector('[aria-invalid="true"]');
                (firstInvalidField || document.getElementById('errores-validacion'))?.focus();
            });
        </script>
    @endif
</body>
</html>
