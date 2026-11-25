@php
    $tournamentTitle = \App\Models\GlobalSetting::tournamentTitle();
    $tournamentSubtitle = \App\Models\GlobalSetting::tournamentSubtitle();
    $organizationName = \App\Models\GlobalSetting::organizationName();
    $impersonating = session()->has('impersonator_id');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $tournamentTitle)</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="portal-page min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
    <a href="#contenido-principal" class="sr-only left-4 top-4 z-50 rounded-lg bg-white px-4 py-3 font-semibold text-brand-950 shadow-lg focus:fixed focus:not-sr-only focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-400">Saltar al contenido principal</a>

    @if($impersonating)
        <div class="border-b border-amber-300 bg-amber-100 px-4 py-2 text-xs text-amber-950">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2">
                <span>Estás operando temporalmente como <strong>{{ auth()->user()->accountLabel() }}</strong>.</span>
                <form method="POST" action="{{ route('impersonation.destroy') }}">
                    @csrf
                    <button class="rounded-lg bg-amber-400 px-3 py-1 font-semibold text-brand-950 hover:bg-amber-300">Volver a administrador</button>
                </form>
            </div>
        </div>
    @endif

    <header class="border-b-4 border-brand-400 bg-brand-900 text-white">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="grid grid-cols-1 gap-x-6 gap-y-4 pt-5 sm:grid-cols-[minmax(0,1fr)_auto]">
                <a href="{{ route('public.home') }}" class="flex min-w-0 items-center gap-3 sm:col-start-1 sm:row-start-1">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-amber-400 text-sm font-black tracking-tight text-brand-950">
                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $tournamentTitle) ?: 'TH', 0, 3)) }}
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-base font-bold sm:text-lg">{{ $tournamentTitle }}</span>
                        <span class="block truncate text-xs text-brand-100">{{ $organizationName }} · {{ $tournamentSubtitle }}</span>
                    </span>
                </a>

                @auth
                    <div class="flex flex-col gap-1 justify-self-end pb-2 text-sm sm:col-start-2 sm:row-span-2 sm:row-start-1 sm:self-end">
                        <span class="font-semibold text-brand-50">{{ auth()->user()->accountLabel() }}</span>
                        <div class="flex items-center gap-2">
                            @if(auth()->user()->isAdmin())
                                <a href="{{ route('admin.settings.index') }}" aria-label="Configuración del torneo" title="Configuración" @class([
                                    'inline-flex h-9 w-9 items-center justify-center rounded-lg border border-brand-600 text-brand-50 hover:bg-brand-800',
                                    'bg-amber-400 text-brand-950 border-amber-300 hover:bg-amber-300' => request()->routeIs('admin.settings.*'),
                                ])>
                                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 0 0-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 0 0-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 0 0-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 0 0-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 0 0 1.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065Z"/><circle cx="12" cy="12" r="3"/></svg>
                                </a>
                                <a href="{{ route('admin.audit.index') }}" aria-label="Auditoría del sistema" title="Auditoría" @class([
                                    'inline-flex h-9 w-9 items-center justify-center rounded-lg border border-brand-600 text-brand-50 hover:bg-brand-800',
                                    'bg-amber-400 text-brand-950 border-amber-300 hover:bg-amber-300' => request()->routeIs('admin.audit.*'),
                                ])>
                                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2"/></svg>
                                </a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="inline-flex h-9 items-center justify-center rounded-lg border border-brand-600 px-3 font-medium text-brand-50 hover:bg-brand-800">Salir</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="justify-self-end rounded-lg bg-amber-400 px-4 py-2 text-sm font-semibold text-brand-950 hover:bg-amber-300 sm:col-start-2 sm:row-start-1 sm:self-center">Iniciar sesión</a>
                @endauth

                <div class="flex min-w-0 flex-wrap items-end gap-x-5 gap-y-2 sm:col-start-1 sm:row-start-2">
                    <nav aria-label="Navegación principal" class="flex gap-1 overflow-x-auto">
                        @foreach([
                            ['route' => 'public.home', 'active' => 'public.home|public.standings', 'label' => 'General'],
                            ['route' => 'public.fixture', 'active' => 'public.fixture', 'label' => 'Fixture'],
                            ['route' => 'public.teams', 'active' => 'public.teams|public.team', 'label' => 'Equipos'],
                        ] as $tab)
                            @php
                                $isCurrent = request()->routeIs(...explode('|', $tab['active']));
                            @endphp
                            <a href="{{ route($tab['route']) }}" @if($isCurrent) aria-current="page" @endif @class([
                                'portal-tab rounded-t-lg px-5 py-3 text-sm font-semibold',
                                'bg-slate-50 text-brand-900' => $isCurrent,
                                'text-brand-100 hover:bg-brand-800' => ! $isCurrent,
                            ])>{{ $tab['label'] }}</a>
                        @endforeach
                    </nav>
                    <div class="mb-1 flex items-center gap-2">
                        <a href="{{ route('public.help') }}" @if(request()->routeIs('public.help')) aria-current="page" @endif class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-brand-100 hover:bg-brand-800">
                            <span aria-hidden="true" class="inline-flex h-5 w-5 items-center justify-center rounded-full border border-current text-xs font-bold">?</span>
                            Ayuda
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main id="contenido-principal" tabindex="-1" class="mx-auto min-w-0 max-w-6xl px-4 py-8 sm:px-6">
        @if(session('success'))
            <div role="status" class="mb-6 rounded-lg border border-brand-200 bg-brand-50 p-4 text-sm font-medium text-brand-900">{{ session('success') }}</div>
        @endif
        @if(isset($errors) && $errors->any())
            <div role="alert" class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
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

    <footer class="mx-auto max-w-6xl border-t border-slate-200 px-6 py-6 text-xs text-slate-500">
        {{ $organizationName }} · {{ $tournamentTitle }}
    </footer>
</body>
</html>
