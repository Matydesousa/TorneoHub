@extends('layouts.public')
@section('title', 'Tablas de posiciones · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
<a href="{{ route('public.home') }}" class="text-sm font-semibold text-brand-800 hover:underline">← Volver a General</a>
<h1 class="mt-3 text-2xl font-bold text-brand-950">Tablas de posiciones</h1>
<p class="mt-1 text-sm text-slate-500">La tabla general suma únicamente los puntos de las disciplinas finalizadas.</p>

<section class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
    <h2 class="text-lg font-bold text-brand-950">Tabla general acumulada</h2>
    <x-general-standings :standings="$generalStandings" :teams="$teams" :disciplines="$disciplines" />
</section>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    @foreach($disciplines as $discipline)
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-bold text-brand-950">{{ $discipline->name }}</h2>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $discipline->isClosed() ? 'bg-brand-100 text-brand-900' : 'bg-amber-100 text-amber-900' }}">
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
