@extends('layouts.public')
@section('title', $team->name.' · Equipos · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
<a href="{{ route('public.teams') }}" class="text-sm font-semibold text-brand-800 hover:underline">← Equipos</a>

<div class="mt-3 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-brand-950">{{ $team->name }}</h1>
        <p class="mt-1 text-sm text-slate-500">Inscripciones y planteles por disciplina</p>
    </div>
    @if($canViewPrivate)
        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900">
            {{ $isTeamLocked ? 'Inscripción cerrada' : ($isOperator ? 'Administración' : 'Tu equipo') }}
        </span>
    @endif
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
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-brand-900">{{ $discipline->name }}</h2>
                <span class="text-xs text-slate-500">
                    @if($canViewPrivate)
                        {{ $state['starters'] }} titular(es) · {{ $state['substitutes'] }} suplente(s)
                    @else
                        {{ $state['total'] }} participante(s)
                    @endif
                </span>
            </div>

            @if($canViewPrivate)
                <details class="mt-3 rounded-lg p-3 text-sm {{ $state['is_compliant'] ? 'bg-brand-50 text-brand-900' : 'bg-amber-50 text-amber-900' }}">
                    <summary class="font-semibold">{{ $state['is_compliant'] ? 'Plantel conforme a las reglas' : 'Requisitos pendientes del plantel' }}</summary>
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
                    <button class="text-xs font-semibold text-brand-800 hover:underline">Comprobar requisitos del plantel</button>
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
                    <summary class="text-sm font-semibold text-brand-800">Inscribir participante en {{ $discipline->name }}</summary>
                    <form method="POST" action="{{ route('rosters.enroll', [$team, $discipline]) }}" enctype="multipart/form-data" class="mt-4 space-y-4 rounded-lg bg-slate-50 p-4">
                        @csrf
                        @include('roster.participant-fields', ['formPrefix' => 'enroll-'.$discipline->id, 'participant' => null, 'entry' => null])
                        <button class="rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-950">Inscribir participante</button>
                    </form>
                </details>
            @endif
        </section>
    @empty
        <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">No hay disciplinas creadas todavía.</div>
    @endforelse
</div>
@endsection
