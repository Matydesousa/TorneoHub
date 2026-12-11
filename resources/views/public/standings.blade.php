@extends('layouts.public')
@section('title', 'Tablas de posiciones · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
<div class="flex flex-col gap-6">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-brand-950">Tablas de posiciones</h1>
            <p class="mt-2 text-sm text-slate-500">La clasificación general y los resultados de cada disciplina, en un solo lugar.</p>
        </div>
        <a href="{{ route('public.home') }}" class="self-start rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-brand-800 hover:bg-brand-50">← Volver a General</a>
    </header>

    @if($showGeneralStandings)
    <section aria-labelledby="tabla-general" class="th-card min-w-0 border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="tabla-general" class="text-lg font-bold text-brand-950">Tabla general acumulada</h2>
            <span class="rounded-full bg-accent-50 px-3 py-1 text-xs font-semibold text-accent-900">Se actualiza al finalizar cada disciplina</span>
        </div>
        <p class="mt-2 text-sm text-slate-500">Los puntos se suman únicamente a medida que las disciplinas van finalizando.</p>
        <x-general-standings :standings="$generalStandings" :teams="$teams" :disciplines="$disciplines" labelled-by="tabla-general" class="mt-4" />
    </section>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        @foreach($disciplines as $discipline)
            <section aria-labelledby="tabla-{{ $discipline->slug }}" class="th-card min-w-0 border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="tabla-{{ $discipline->slug }}" class="text-lg font-bold text-brand-950">{{ $discipline->name }}</h2>
                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $discipline->isClosed() ? 'bg-brand-50 text-brand-800' : 'bg-slate-100 text-slate-600' }}">
                        {{ $discipline->isClosed() ? 'Definitiva' : 'Provisoria' }}
                    </span>
                </div>
                <div class="mt-4">
                    <x-discipline-standings :discipline="$discipline" :standings="$discipline->standings" :teams="$teams" />
                </div>
                <a href="{{ route('public.fixture', ['disciplina' => $discipline->slug]) }}" class="mt-4 inline-block text-sm font-semibold text-brand-800 hover:underline">Ver fixture y resultados →</a>
            </section>
        @endforeach
    </div>
</div>
@endsection
