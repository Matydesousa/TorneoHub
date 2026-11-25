@extends('layouts.public')
@section('title', 'Equipos · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
<h1 class="text-2xl font-bold text-brand-950">Equipos</h1>
<p class="mt-2 text-sm text-slate-500">Todos los equipos participantes del torneo. Entrá a cada uno para consultar sus planteles por disciplina.</p>

<div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @forelse($teams as $team)
        <a href="{{ route('public.team', $team) }}" class="rounded-xl border border-slate-200 bg-white p-6 transition hover:border-brand-500">
            <span class="inline-flex rounded-lg bg-brand-100 px-3 py-2 text-sm font-bold text-brand-900">{{ $team->short_name }}</span>
            <h2 class="mt-4 font-semibold text-brand-950">{{ $team->name }}</h2>
            <p class="mt-2 text-sm text-slate-500">{{ $team->active_participants_count }} {{ $team->active_participants_count === 1 ? 'participante' : 'participantes' }} · {{ $disciplinesCount }} disciplinas</p>
            <span class="mt-4 block text-sm font-semibold text-brand-800">
                {{ auth()->user()?->canManageTeam($team->id) ? (auth()->user()->isOperator() ? 'Ver y administrar' : 'Administrar mi equipo') : 'Ver participantes' }} →
            </span>
        </a>
    @empty
        <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500 sm:col-span-2 lg:col-span-3">
            Todavía no hay equipos cargados en el torneo.
        </div>
    @endforelse
</div>
@endsection
