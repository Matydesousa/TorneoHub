@extends('layouts.public')
@section('title', $team->name.' · Equipos · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
<a href="{{ route('public.teams') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-700 hover:underline">← Equipos</a>

<div class="th-card mt-3 overflow-hidden border border-slate-200/80 bg-white shadow-sm">
    <div class="h-1.5 w-full" style="background-color: {{ $team->color ?: '#059669' }}"></div>
    <div class="flex flex-wrap items-center justify-between gap-3 p-6">
        <div class="flex items-center gap-3">
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl text-sm font-extrabold text-white shadow-sm" style="background-color: {{ $team->color ?: '#059669' }}">
                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($team->short_name, 0, 3)) }}
            </span>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ $team->name }}</h1>
                <p class="mt-0.5 text-sm text-slate-500">Inscripciones y planteles por disciplina</p>
            </div>
        </div>
        @if($canViewPrivate)
            <span class="rounded-full bg-accent-100 px-3.5 py-1 text-xs font-bold text-accent-900">
                {{ $isTeamLocked ? 'Inscripción cerrada' : ($isOperator ? 'Administración' : 'Tu equipo') }}
            </span>
        @endif
    </div>
</div>

@if($canViewPrivate && $maxRegistrationsPerTeam)
    <p class="mt-3 text-xs text-slate-500">{{ $registrationCount }} / {{ $maxRegistrationsPerTeam }} inscripciones activas entre todas las disciplinas.</p>
@endif

<div class="mt-6 flex flex-col gap-5">
    @forelse($disciplines as $discipline)
        @php
            $state = $compliance[$discipline->id];
            $entries = $rostersByDiscipline->get($discipline->id, collect());
            $canEditDiscipline = $canManage && ($isOperator || (! $isTeamLocked && ! $discipline->is_roster_locked && ! $discipline->isClosed()));
        @endphp
        <section class="th-card border border-slate-200/80 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-extrabold text-slate-900">{{ $discipline->name }}</h2>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                    @if($canViewPrivate)
                        {{ $state['starters'] }} titular(es) · {{ $state['substitutes'] }} suplente(s)
                    @else
                        {{ $state['total'] }} participante(s)
                    @endif
                </span>
            </div>

            @if($canViewPrivate)
                <details class="mt-3 rounded-xl p-3 text-sm {{ $state['is_compliant'] ? 'bg-brand-50 text-brand-900' : 'bg-accent-100/70 text-accent-900' }}">
                    <summary class="text-xs font-bold">{{ $state['is_compliant'] ? 'Plantel conforme a las reglas' : 'Requisitos pendientes del plantel' }}</summary>
                    @if($state['errors'] !== [])
                        <ul class="mt-2 list-disc space-y-1 pl-5 text-xs">
                            @foreach($state['errors'] as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-2 text-xs">Se cumplen todos los cupos y requisitos configurados para esta disciplina.</p>
                    @endif
                </details>
            @endif

            @if($canManage)
                <form method="POST" action="{{ route('rosters.validate', [$team, $discipline]) }}" class="mt-3">
                    @csrf
                    <button class="text-xs font-bold text-brand-700 hover:underline">Comprobar requisitos del plantel</button>
                </form>
            @endif

            <div class="mt-4 divide-y divide-slate-100">
                @forelse($entries as $entry)
                    @include('public.participant-detail', ['participant' => $entry->participant, 'entry' => $entry, 'discipline' => $discipline])
                @empty
                    <p class="py-4 text-sm text-slate-500">Todavía no hay participantes inscriptos en {{ $discipline->name }}.</p>
                @endforelse
            </div>

            @if($canEditDiscipline)
                <details class="mt-4 border-t border-slate-100 pt-3">
                    <summary class="text-sm font-bold text-brand-700">Inscribir participante en {{ $discipline->name }}</summary>
                    <form method="POST" action="{{ route('rosters.enroll', [$team, $discipline]) }}" enctype="multipart/form-data" class="mt-4 space-y-4 rounded-xl bg-slate-50 p-4">
                        @csrf
                        @include('roster.participant-fields', ['formPrefix' => 'enroll-'.$discipline->id, 'participant' => null, 'entry' => null])
                        <button class="rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">Inscribir participante</button>
                    </form>
                </details>
            @endif
        </section>
    @empty
        <div class="th-card border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">No hay disciplinas creadas todavía.</div>
    @endforelse
</div>
@endsection
