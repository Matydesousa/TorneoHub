@extends('layouts.public')
@section('title', 'Tablas de posiciones · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
<a href="{{ route('public.home') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-700 hover:underline">← Volver a General</a>
<h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900">Tablas de posiciones</h1>
<p class="mt-1 text-sm text-slate-500">La tabla general suma únicamente los puntos de las disciplinas finalizadas.</p>

<section class="th-card mt-6 border border-slate-200/80 bg-white p-6 shadow-sm">
    <h2 class="text-lg font-extrabold text-slate-900">Tabla general acumulada</h2>
    <x-general-standings :standings="$generalStandings" :teams="$teams" :disciplines="$disciplines" />
</section>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    @foreach($disciplines as $discipline)
        <section class="th-card border border-slate-200/80 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-extrabold text-slate-900">{{ $discipline->name }}</h2>
                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $discipline->isClosed() ? 'bg-brand-100 text-brand-800' : 'bg-accent-100 text-accent-900' }}">
                    {{ $discipline->isClosed() ? 'Finalizada' : 'En curso' }}
                </span>
            </div>
            <div class="mt-3">
                <x-discipline-standings :discipline="$discipline" :standings="$discipline->standings" :teams="$teams" />
            </div>
        </section>
    @endforeach
</div>
@endsection
