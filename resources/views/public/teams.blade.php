@extends('layouts.public')
@section('title', 'Equipos · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
<h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Equipos participantes</h1>
<p class="mt-1 text-sm text-slate-500">Todos los equipos del certamen. Entrá a cada uno para consultar sus planteles por disciplina.</p>

<div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
    @forelse($teams as $team)
        <a href="{{ route('public.team', $team) }}" class="th-card group overflow-hidden border border-slate-200/80 bg-white shadow-sm transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md">
            <div class="h-1.5 w-full" style="background-color: {{ $team->color ?: '#059669' }}"></div>
            <div class="p-6">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-800">
                        <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $team->color ?: '#059669' }}"></span>
                        {{ $team->short_name }}
                    </span>
                    <span class="text-xs font-semibold text-slate-400">{{ $disciplinesCount }} disciplinas</span>
                </div>
                <h2 class="mt-4 text-lg font-extrabold text-slate-900 group-hover:text-brand-700">{{ $team->name }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $team->active_participants_count }} {{ $team->active_participants_count === 1 ? 'participante' : 'participantes' }}</p>
                <span class="mt-4 inline-flex items-center text-xs font-bold text-brand-700">
                    {{ auth()->user()?->canManageTeam($team->id) ? (auth()->user()->isOperator() ? 'Ver y administrar' : 'Administrar mi equipo') : 'Ver participantes' }} →
                </span>
            </div>
        </a>
    @empty
        <div class="th-card border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500 sm:col-span-2 lg:col-span-3">
            Todavía no hay equipos cargados en el torneo.
        </div>
    @endforelse
</div>
@endsection
