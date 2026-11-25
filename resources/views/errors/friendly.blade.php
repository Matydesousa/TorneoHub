@extends('layouts.public')
@section('title', ($title ?? 'Aviso').' · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
<div class="mx-auto max-w-xl rounded-xl border border-slate-200 bg-white p-6 text-center shadow-sm sm:p-8">
    <h1 class="text-2xl font-bold text-brand-950">{{ $title ?? 'No pudimos completar la acción' }}</h1>
    <p class="mt-3 text-sm leading-6 text-slate-600">{{ $message ?? 'Intentá nuevamente más tarde.' }}</p>
    <div class="mt-6 flex flex-wrap justify-center gap-3">
        <a href="{{ route('public.home') }}" class="inline-flex items-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-900">Volver a General</a>
        <a href="{{ route('public.fixture') }}" class="inline-flex items-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Ver Fixture</a>
    </div>
</div>
@endsection
