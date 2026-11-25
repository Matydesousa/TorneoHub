@extends('layouts.public')
@section('title', 'Ayuda · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
<header class="rounded-xl bg-brand-900 p-6 text-white sm:p-8">
    <p class="text-xs font-semibold uppercase tracking-widest text-amber-300">Guía del sistema</p>
    <h1 class="mt-2 text-2xl font-bold sm:text-3xl">Ayuda de {{ \App\Models\GlobalSetting::tournamentTitle() }}</h1>
    <p class="mt-3 max-w-3xl text-sm leading-6 text-brand-100">Información sobre cómo consultar el torneo, participar como equipo y utilizar las herramientas de organización.</p>
</header>

<div class="mt-6 grid gap-5 lg:grid-cols-2">
    <section class="rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-lg font-bold text-brand-950">Estructura y privacidad</h2>
        <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-slate-600">
            <li><strong>General:</strong> reúne las novedades del certamen y la tabla general acumulada.</li>
            <li><strong>Tabla general:</strong> suma únicamente los puntos de las disciplinas finalizadas según la escala vigente ({{ implode(', ', $pointsScheme) }}). Mientras una disciplina está en curso, sus posiciones son provisorias.</li>
            <li><strong>Privacidad de imágenes:</strong>
                @if($requireAuthForImages)
                    para visualizar las imágenes de publicaciones y las fotos de perfil de los equipos es necesario iniciar sesión; sin sesión iniciada se muestra un aviso para contactar con el delegado de su equipo.
                @else
                    las imágenes de publicaciones y fotos de perfil son visibles públicamente (el administrador puede restringirlas en cualquier momento desde Configuración).
                @endif
            </li>
            <li><strong>Datos personales:</strong> números de documento, fechas de nacimiento y archivos adjuntos ({{ $documentLabel }}) solo son visibles para el delegado del equipo correspondiente, mesa de control y administración.</li>
        </ul>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-lg font-bold text-brand-950">Roles del sistema</h2>
        <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-slate-600">
            <li><strong>Público general:</strong> consulta novedades, horarios, resultados, tablas y nóminas de equipos sin cuenta.</li>
            <li><strong>Delegado de equipo:</strong> cuenta asignada a un equipo específico ({{ $teamsCount }} equipo(s) activos) para inscribir participantes, editar datos, validar planteles y compartir novedades.</li>
            <li><strong>Mesa de control:</strong> genera y programa el fixture, carga marcadores o tiempos, revisa documentación y administra publicaciones.</li>
            <li><strong>Administrador:</strong> configura el título, equipos, disciplinas, reglas, escala de puntos, privacidad de imágenes, usuarios y consulta la auditoría.</li>
        </ul>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-2">
        <h2 class="text-lg font-bold text-brand-950">Disciplinas y reglas vigentes</h2>
        @if($disciplines->isEmpty())
            <p class="mt-2 text-sm text-slate-500">Todavía no hay disciplinas configuradas.</p>
        @else
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($disciplines as $discipline)
                    @php
                        $rules = $discipline->rosterRules();
                    @endphp
                    <article class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-bold text-brand-950">{{ $discipline->name }}</h3>
                            <span class="rounded-full bg-white px-2 py-0.5 text-xs font-semibold text-slate-600">{{ $discipline->competitionModeLabel() }}</span>
                        </div>
                        <ul class="mt-2 space-y-1 text-xs text-slate-600">
                            <li>Titulares: {{ $rules['min_starters'] === $rules['max_starters'] ? $rules['min_starters'] : $rules['min_starters'].' a '.$rules['max_starters'] }}</li>
                            <li>Suplentes: {{ $rules['min_substitutes'] === $rules['max_substitutes'] ? $rules['min_substitutes'] : $rules['min_substitutes'].' a '.$rules['max_substitutes'] }}</li>
                            @if($rules['min_female_starters'] > 0)<li>Mínimo femenino en titulares: {{ $rules['min_female_starters'] }}</li>@endif
                            @if($rules['min_male_starters'] > 0)<li>Mínimo masculino en titulares: {{ $rules['min_male_starters'] }}</li>@endif
                            @if($rules['required_roles'] !== [])<li>Roles obligatorios: {{ implode(', ', $rules['required_roles']) }}</li>@endif
                        </ul>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
