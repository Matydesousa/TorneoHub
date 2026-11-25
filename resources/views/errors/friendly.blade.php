@extends('layouts.public')
@section('title', ($title ?? 'Aviso').' · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
<div class="th-card mx-auto max-w-xl border border-slate-200/80 bg-white p-8 text-center shadow-sm">
    <h1 class="text-2xl font-extrabold text-slate-900">{{ $title ?? 'No pudimos completar la acción' }}</h1>
    <p class="mt-3 text-sm leading-6 text-slate-600">{{ $message ?? 'Intentá nuevamente más tarde.' }}</p>
    <div class="mt-6 flex flex-wrap justify-center gap-3">
        <a href="{{ route('public.home') }}" class="inline-flex items-center rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">Volver a General</a>
        <a href="{{ route('public.fixture') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:border-brand-400">Ver Fixture</a>
    </div>
</div>
@endsection
