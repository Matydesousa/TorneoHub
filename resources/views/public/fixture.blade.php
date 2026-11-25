@extends('layouts.public')
@section('title', 'Fixture · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-brand-950">Fixture y resultados</h1>
        <p class="mt-1 text-sm text-slate-500">Consultá cuándo juega cada equipo y seguí la clasificación de cada disciplina.</p>
    </div>
</div>

@if($disciplines->isEmpty())
    <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
        Todavía no hay disciplinas configuradas. El administrador puede crearlas desde Configuración.
    </div>
@else
    <nav aria-label="Disciplinas del fixture" class="mt-5 flex flex-wrap gap-2">
        @foreach($disciplines as $discipline)
            @php
                $isActive = $activeDiscipline && $activeDiscipline->id === $discipline->id;
            @endphp
            <a href="{{ route('public.fixture', ['disciplina' => $discipline->slug]) }}" @if($isActive) aria-current="page" @endif @class([
                'rounded-lg border px-4 py-2 text-sm font-semibold',
                'border-brand-800 bg-brand-800 text-white' => $isActive,
                'border-slate-200 bg-white text-slate-700 hover:border-brand-500' => ! $isActive,
            ])>
                {{ $discipline->name }}
                @if($discipline->isClosed())
                    <span class="ml-1 text-xs opacity-80">(Finalizada)</span>
                @endif
            </a>
        @endforeach
    </nav>

    @if($activeDiscipline)
        <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold text-brand-950">{{ $activeDiscipline->name }}</h2>
                    <p class="text-xs text-slate-500">
                        Modalidad: {{ $activeDiscipline->competitionModeLabel() }}
                        @if($activeDiscipline->location) · {{ $activeDiscipline->location }} @endif
                        @if($activeDiscipline->scheduled_at) · {{ $activeDiscipline->scheduled_at->format('d/m/Y H:i') }} @endif
                    </p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $activeDiscipline->isClosed() ? 'bg-brand-100 text-brand-900' : 'bg-amber-100 text-amber-900' }}">
                    {{ $activeDiscipline->isClosed() ? 'Disciplina finalizada' : 'En juego (provisoria)' }}
                </span>
            </div>

            <div class="mt-4">
                <x-discipline-standings :discipline="$activeDiscipline" :standings="$standings" :teams="$teams" />
            </div>
        </section>

        @if($canManageFixture && ! $activeDiscipline->isClosed() && $activeDiscipline->isMatchBased())
            <section class="mt-5 rounded-xl border border-brand-200 bg-white p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-brand-950">Gestión rápida de fixture</h3>
                        <p class="text-xs text-slate-500">Generá todos los cruces automáticamente o agregá un encuentro puntual.</p>
                    </div>
                    <form method="POST" action="{{ route('matches.generate', $activeDiscipline) }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <label class="inline-flex items-center gap-1.5 text-xs text-slate-600">
                            <input type="checkbox" name="replace_unplayed" value="1" class="rounded border-slate-300 text-brand-700">
                            <span>Reemplazar pendientes</span>
                        </label>
                        <button class="rounded-lg bg-brand-800 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-950">Generar todos contra todos</button>
                    </form>
                </div>

                <details class="mt-4 border-t border-slate-100 pt-3">
                    <summary class="text-sm font-semibold text-brand-800">Agregar encuentro manualmente</summary>
                    <form method="POST" action="{{ route('matches.store', $activeDiscipline) }}" class="mt-3 grid gap-3 sm:grid-cols-3">
                        @csrf
                        <label class="text-xs">Instancia
                            <select name="stage" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                <option value="qualifying">Clasificación</option>
                                <option value="semifinal">Semifinal</option>
                                <option value="third_place">3.º y 4.º puesto</option>
                                <option value="final">Final</option>
                                <option value="tie_break">Desempate</option>
                            </select>
                        </label>
                        <label class="text-xs">Ronda
                            <input type="number" name="round" value="1" min="1" max="99" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        </label>
                        <label class="text-xs">Lugar
                            <input type="text" name="location" value="{{ $activeDiscipline->location }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        </label>
                        <label class="text-xs">Equipo local
                            <select name="home_team_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                <option value="">A definir</option>
                                @foreach($teams as $team)
                                    <option value="{{ $team->id }}">{{ $team->short_name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-xs">Equipo visitante
                            <select name="away_team_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                <option value="">A definir</option>
                                @foreach($teams as $team)
                                    <option value="{{ $team->id }}">{{ $team->short_name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-xs">Día y horario
                            <input type="datetime-local" name="scheduled_at" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        </label>
                        <div class="sm:col-span-3">
                            <button class="rounded-lg bg-brand-800 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-950">Agregar encuentro</button>
                        </div>
                    </form>
                </details>
            </section>
        @endif

        @if($activeDiscipline->isTimedTrial())
            <div class="mt-6 flex flex-col gap-4">
                @forelse($teams as $team)
                    @include('public.fixture-timed-team', ['team' => $team, 'record' => $timedRecords->get($team->id)])
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">No hay equipos registrados todavía.</div>
                @endforelse
            </div>
        @else
            @php
                $groupedMatches = $matches->groupBy(fn ($match) => $match->stage === 'qualifying' ? 'Ronda '.$match->round : $match->stageLabel());
            @endphp
            <div class="mt-6 flex flex-col gap-6">
                @forelse($groupedMatches as $groupTitle => $groupMatches)
                    <section>
                        <h3 class="mb-3 text-sm font-bold uppercase tracking-wide text-slate-500">{{ $groupTitle }}</h3>
                        <div class="flex flex-col gap-3">
                            @foreach($groupMatches as $match)
                                @include('public.fixture-match')
                            @endforeach
                        </div>
                    </section>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">Todavía no hay encuentros programados en {{ $activeDiscipline->name }}.</div>
                @endforelse
            </div>
        @endif
    @endif
@endif
@endsection
