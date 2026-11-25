@extends('layouts.public')
@section('title', 'Fixture · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
<div>
    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Fixture y resultados</h1>
    <p class="mt-1 text-sm text-slate-500">Consultá horarios, marcadores y la clasificación de cada disciplina.</p>
</div>

@if($disciplines->isEmpty())
    <div class="th-card mt-6 border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
        Todavía no hay disciplinas configuradas. El administrador puede crearlas desde Configuración.
    </div>
@else
    <nav aria-label="Disciplinas del fixture" class="mt-5 flex gap-2 overflow-x-auto pb-1">
        @foreach($disciplines as $discipline)
            @php
                $isActive = $activeDiscipline && $activeDiscipline->id === $discipline->id;
            @endphp
            <a href="{{ route('public.fixture', ['disciplina' => $discipline->slug]) }}" @if($isActive) aria-current="page" @endif @class([
                'inline-flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-xs font-semibold sm:text-sm',
                'border-brand-600 bg-brand-600 text-white shadow-sm' => $isActive,
                'border-slate-200 bg-white text-slate-700 hover:border-brand-400' => ! $isActive,
            ])>
                <span class="h-2 w-2 rounded-full {{ $discipline->isClosed() ? ($isActive ? 'bg-white' : 'bg-brand-600') : ($isActive ? 'bg-accent-400' : 'bg-accent-500') }}"></span>
                <span>{{ $discipline->name }}</span>
            </a>
        @endforeach
    </nav>

    @if($activeDiscipline)
        <section class="th-card mt-5 border border-slate-200/80 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900">{{ $activeDiscipline->name }}</h2>
                    <p class="text-xs text-slate-500">
                        {{ $activeDiscipline->competitionModeLabel() }}
                        @if($activeDiscipline->location) · {{ $activeDiscipline->location }} @endif
                        @if($activeDiscipline->scheduled_at) · {{ $activeDiscipline->scheduled_at->format('d/m/Y H:i') }} @endif
                    </p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $activeDiscipline->isClosed() ? 'bg-brand-100 text-brand-800' : 'bg-accent-100 text-accent-900' }}">
                    {{ $activeDiscipline->isClosed() ? 'Disciplina finalizada' : 'En juego (provisoria)' }}
                </span>
            </div>

            <div class="mt-4">
                <x-discipline-standings :discipline="$activeDiscipline" :standings="$standings" :teams="$teams" />
            </div>
        </section>

        @if($canManageFixture && ! $activeDiscipline->isClosed() && $activeDiscipline->isMatchBased())
            <section class="th-card mt-5 border border-brand-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Gestión rápida de fixture</h3>
                        <p class="text-xs text-slate-500">Generá todos los cruces automáticamente o agregá un encuentro puntual.</p>
                    </div>
                    <form method="POST" action="{{ route('matches.generate', $activeDiscipline) }}" class="flex flex-wrap items-center gap-3">
                        @csrf
                        <label class="inline-flex items-center gap-1.5 text-xs text-slate-600">
                            <input type="checkbox" name="replace_unplayed" value="1" class="rounded border-slate-300 text-brand-600">
                            <span>Reemplazar pendientes</span>
                        </label>
                        <button class="rounded-xl bg-brand-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-brand-700">Generar todos contra todos</button>
                    </form>
                </div>

                <details class="mt-4 border-t border-slate-100 pt-3">
                    <summary class="text-sm font-semibold text-brand-700">Agregar encuentro manualmente</summary>
                    <form method="POST" action="{{ route('matches.store', $activeDiscipline) }}" class="mt-3 grid gap-3 sm:grid-cols-3">
                        @csrf
                        <label class="text-xs">Instancia
                            <select name="stage" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                                <option value="qualifying">Clasificación</option>
                                <option value="semifinal">Semifinal</option>
                                <option value="third_place">3.º y 4.º puesto</option>
                                <option value="final">Final</option>
                                <option value="tie_break">Desempate</option>
                            </select>
                        </label>
                        <label class="text-xs">Ronda
                            <input type="number" name="round" value="1" min="1" max="99" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                        </label>
                        <label class="text-xs">Lugar
                            <input type="text" name="location" value="{{ $activeDiscipline->location }}" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                        </label>
                        <label class="text-xs">Equipo local
                            <select name="home_team_id" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                                <option value="">A definir</option>
                                @foreach($teams as $team)
                                    <option value="{{ $team->id }}">{{ $team->short_name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-xs">Equipo visitante
                            <select name="away_team_id" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                                <option value="">A definir</option>
                                @foreach($teams as $team)
                                    <option value="{{ $team->id }}">{{ $team->short_name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-xs">Día y horario
                            <input type="datetime-local" name="scheduled_at" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                        </label>
                        <div class="sm:col-span-3">
                            <button class="rounded-xl bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700">Agregar encuentro</button>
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
                    <div class="th-card border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">No hay equipos registrados todavía.</div>
                @endforelse
            </div>
        @else
            @php
                $groupedMatches = $matches->groupBy(fn ($match) => $match->stage === 'qualifying' ? 'Ronda '.$match->round : $match->stageLabel());
            @endphp
            <div class="mt-6 flex flex-col gap-6">
                @forelse($groupedMatches as $groupTitle => $groupMatches)
                    <section>
                        <h3 class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-500">
                            <span class="h-1.5 w-1.5 rounded-full bg-brand-600"></span>
                            {{ $groupTitle }}
                        </h3>
                        <div class="grid gap-3 md:grid-cols-2">
                            @foreach($groupMatches as $match)
                                @include('public.fixture-match')
                            @endforeach
                        </div>
                    </section>
                @empty
                    <div class="th-card border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Todavía no hay encuentros programados en {{ $activeDiscipline->name }}.</div>
                @endforelse
            </div>
        @endif
    @endif
@endif
@endsection
