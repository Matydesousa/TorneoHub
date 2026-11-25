@extends('layouts.public')
@section('title', 'Configuración · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-brand-950">Configuración del torneo</h1>
        <p class="mt-1 text-sm text-slate-500">Adaptá el certamen, equipos, disciplinas, reglas, privacidad de imágenes y cuentas de usuario.</p>
    </div>
    <a href="{{ route('admin.audit.index') }}" class="rounded-lg border border-brand-700 px-4 py-2 text-xs font-semibold text-brand-800 hover:bg-brand-50">Ver auditoría →</a>
</div>

<div class="mt-6 space-y-6">
    @include('admin.settings.partials.general')
    @include('admin.settings.partials.teams')
    @include('admin.settings.partials.disciplines')
    @include('admin.settings.partials.users')
</div>
@endsection
