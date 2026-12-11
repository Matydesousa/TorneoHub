@extends('layouts.public')
@section('title', 'Configuración · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700">Panel de organización</span>
        <h1 class="mt-1 text-2xl font-bold text-brand-950">Configuración del torneo</h1>
        <p class="mt-1 text-sm text-slate-500">Adaptá apariencia, reglas, equipos, disciplinas, privacidad y cuentas de acceso.</p>
    </div>
    <a href="{{ route('admin.audit.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-brand-800 hover:bg-brand-50">
        Ver auditoría →
    </a>
</div>

<div class="mt-6 space-y-6">
    @include('admin.settings.partials.appearance')
    @include('admin.settings.partials.general')
    @include('admin.settings.partials.teams')
    @include('admin.settings.partials.disciplines')
    @include('admin.settings.partials.users')
</div>
@endsection
