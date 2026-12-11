@extends('layouts.public')
@section('title', 'Ayuda · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
@php
    $teamSingularLower = mb_strtolower($teamLabelSingular);
    $teamPluralLower = mb_strtolower($teamLabelPlural);
@endphp
<header class="th-card border border-brand-200/70 bg-gradient-to-br from-brand-50/80 via-white to-accent-50/60 p-6 sm:p-8">
    <span class="inline-flex items-center rounded-full bg-brand-100 px-3 py-1 text-xs font-semibold text-brand-800">Guía del sistema</span>
    <h1 class="mt-3 text-2xl font-bold text-brand-950 sm:text-3xl">Ayuda de {{ \App\Models\GlobalSetting::tournamentTitle() }}</h1>
    <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">Información sobre cómo consultar el torneo, participar como {{ $teamSingularLower }} y configurar las disciplinas y estilos.@if($tournamentLocation) Sede/fecha: <strong>{{ $tournamentLocation }}</strong>.@endif</p>
</header>

<div class="mt-6 grid gap-5 lg:grid-cols-2">
    @if($tournamentRulesSummary !== '')
        <section class="th-card border border-slate-200 bg-white p-6 lg:col-span-2">
            <h2 class="text-lg font-bold text-brand-950">Reglamento y notas del certamen</h2>
            <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $tournamentRulesSummary }}</p>
        </section>
    @endif

    <section class="th-card border border-slate-200 bg-white p-6">
        <h2 class="text-lg font-bold text-brand-950">Estructura y privacidad</h2>
        <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-slate-600">
            <li><strong>General:</strong> reúne la portada del certamen, novedades y accesos rápidos.</li>
            @if($showGeneralStandings)
                <li><strong>Tabla general:</strong> suma únicamente los puntos de las disciplinas finalizadas según la escala vigente ({{ implode(', ', $pointsScheme) }}). Mientras una disciplina está en curso, sus posiciones son provisorias.</li>
            @else
                <li><strong>Posiciones por disciplina:</strong> cada disciplina mantiene su propia tabla independiente.</li>
            @endif
            <li><strong>Privacidad de imágenes:</strong>
                @if($requireAuthForImages)
                    para visualizar las imágenes de publicaciones y las fotos de perfil de los {{ $teamPluralLower }} es necesario iniciar sesión; sin sesión iniciada se muestra un aviso para contactar con el delegado de su {{ $teamSingularLower }}.
                @else
                    las imágenes de publicaciones y fotos de perfil son visibles públicamente (el administrador puede restringirlas desde Configuración).
                @endif
            </li>
            <li><strong>Datos personales:</strong> números de documento, fechas de nacimiento y archivos adjuntos ({{ $documentLabel }}) solo son visibles para el delegado del {{ $teamSingularLower }} correspondiente, mesa de control y administración.</li>
        </ul>
    </section>

    <section class="th-card border border-slate-200 bg-white p-6">
        <h2 class="text-lg font-bold text-brand-950">Roles del sistema</h2>
        <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-slate-600">
            <li><strong>Público general:</strong> consulta novedades, horarios, resultados, tablas y nóminas de {{ $teamPluralLower }} sin cuenta.</li>
            <li><strong>Delegado de {{ $teamSingularLower }}:</strong> cuenta asignada a un {{ $teamSingularLower }} específico ({{ $teamsCount }} {{ $teamsCount === 1 ? $teamSingularLower : $teamPluralLower }} activos) para inscribir participantes, editar datos, validar planteles y compartir novedades.</li>
            <li><strong>Mesa de control:</strong> genera y programa el fixture, carga marcadores o tiempos, revisa documentación y administra publicaciones.</li>
            <li><strong>Administrador:</strong> personaliza logo, paleta y módulos, título, {{ $teamPluralLower }}, disciplinas, reglas, escala de puntos, privacidad de imágenes, usuarios y auditoría.</li>
        </ul>
    </section>

    <section class="th-card border border-slate-200 bg-white p-6 lg:col-span-2">
        <h2 class="text-lg font-bold text-brand-950">Disciplinas y reglas vigentes</h2>
        @if($disciplines->isEmpty())
            <p class="mt-2 text-sm text-slate-500">Todavía no hay disciplinas configuradas.</p>
        @else
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($disciplines as $discipline)
                    @php
                        $rules = $discipline->rosterRules();
                        $quotasText = $discipline->formatCategoryQuotas();
                    @endphp
                    <article class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-bold text-slate-900">{{ $discipline->name }}</h3>
                            <span class="rounded-full bg-white px-2.5 py-0.5 text-xs font-semibold text-brand-700 ring-1 ring-slate-200">{{ $discipline->competitionModeLabel() }}</span>
                        </div>
                        <ul class="mt-2 space-y-1 text-xs text-slate-600">
                            <li>Titulares: {{ $rules['min_starters'] === $rules['max_starters'] ? $rules['min_starters'] : $rules['min_starters'].' a '.$rules['max_starters'] }}</li>
                            <li>Suplentes: {{ $rules['min_substitutes'] === $rules['max_substitutes'] ? $rules['min_substitutes'] : $rules['min_substitutes'].' a '.$rules['max_substitutes'] }}</li>
                            @if($rules['min_female_starters'] > 0)<li>Mínimo femenino en titulares: {{ $rules['min_female_starters'] }}</li>@endif
                            @if($rules['min_male_starters'] > 0)<li>Mínimo masculino en titulares: {{ $rules['min_male_starters'] }}</li>@endif
                            @if($rules['required_roles'] !== [])<li>Roles obligatorios: {{ implode(', ', $rules['required_roles']) }}</li>@endif
                            @if($rules['min_age'] !== null || $rules['max_age'] !== null)
                                <li>Edad: {{ $rules['min_age'] ? 'desde '.$rules['min_age'] : '' }}{{ $rules['min_age'] && $rules['max_age'] ? ' ' : '' }}{{ $rules['max_age'] ? 'hasta '.$rules['max_age'].' años' : 'años' }}</li>
                            @endif
                            @if($rules['allowed_categories'] !== [])<li>Categorías permitidas: {{ implode(', ', $rules['allowed_categories']) }}</li>@endif
                            @if($quotasText !== '')<li>Cupos por categoría: {{ $quotasText }}</li>@endif
                        </ul>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
