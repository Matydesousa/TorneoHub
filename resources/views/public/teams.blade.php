@extends('layouts.public')
@php
    $teamLabelSingular = \App\Models\GlobalSetting::teamLabelSingular();
    $teamLabelPlural = \App\Models\GlobalSetting::teamLabelPlural();
    $teamPluralLower = mb_strtolower($teamLabelPlural);
    $teamSingularLower = mb_strtolower($teamLabelSingular);
@endphp
@section('title', $teamLabelPlural.' · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
<h1 class="text-2xl font-bold text-brand-950">{{ $teamLabelPlural }}</h1>
<p class="mt-2 text-sm text-slate-500">Todos los {{ $teamPluralLower }} del torneo. Entrá a cada uno para conocer quiénes juegan en cada disciplina.</p>

<div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @forelse($teams as $team)
        <a href="{{ route('public.team', $team) }}" class="th-card group overflow-hidden border border-slate-200 bg-white transition hover:border-brand-500">
            <div class="h-1.5 w-full" style="background-color: {{ $team->color ?: '#0f766e' }}"></div>
            <div class="p-6">
                <span class="inline-flex items-center gap-2 rounded-lg bg-brand-100 px-3 py-1.5 text-sm font-bold text-brand-900">
                    <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $team->color ?: '#0f766e' }}"></span>
                    {{ $team->short_name }}
                </span>
                <h2 class="mt-4 font-semibold text-slate-900 group-hover:text-brand-800">{{ $team->name }}</h2>
                <p class="mt-2 text-sm text-slate-500">{{ $team->active_participants_count }} {{ $team->active_participants_count === 1 ? 'participante' : 'participantes' }} · {{ $disciplinesCount }} {{ $disciplinesCount === 1 ? 'disciplina' : 'disciplinas' }}</p>
                <span class="mt-4 block text-sm font-semibold text-brand-800">
                    {{ auth()->user()?->canManageTeam($team->id) ? (auth()->user()->isOperator() ? 'Ver y administrar' : 'Ver mi '.$teamSingularLower) : 'Ver participantes' }} →
                </span>
            </div>
        </a>
    @empty
        <div class="th-card border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500 sm:col-span-2 lg:col-span-3">
            Todavía no hay {{ $teamPluralLower }} cargados en el torneo.
        </div>
    @endforelse
</div>
@endsection
