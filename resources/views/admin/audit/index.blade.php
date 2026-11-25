@extends('layouts.public')
@section('title', 'Auditoría · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
<a href="{{ route('admin.settings.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">← Volver a Configuración</a>
<h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900">Auditoría del sistema</h1>
<p class="mt-1 text-sm text-slate-500">Registro de acciones realizadas por cuentas autenticadas.</p>

<form method="GET" action="{{ route('admin.audit.index') }}" class="th-card mt-5 grid gap-3 border border-slate-200/80 bg-white p-4 shadow-sm sm:grid-cols-5">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Buscar acción o usuario..." class="rounded-xl border-slate-300 text-sm sm:col-span-2">
    <select name="role" class="rounded-xl border-slate-300 text-sm">
        <option value="">Todos los roles</option>
        <option value="admin" @selected(request('role') === 'admin')>Administrador</option>
        <option value="organizer" @selected(request('role') === 'organizer')>Mesa de control</option>
        <option value="team_manager" @selected(request('role') === 'team_manager')>Delegado de equipo</option>
    </select>
    <input type="date" name="from" value="{{ request('from') }}" class="rounded-xl border-slate-300 text-sm">
    <div class="flex gap-2">
        <input type="date" name="to" value="{{ request('to') }}" class="min-w-0 flex-1 rounded-xl border-slate-300 text-sm">
        <button class="rounded-xl bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700">Filtrar</button>
    </div>
</form>

<div class="th-card mt-5 overflow-x-auto border border-slate-200/80 bg-white shadow-sm">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
            <tr>
                <th scope="col" class="px-4 py-3">Fecha</th>
                <th scope="col" class="px-4 py-3">Actor</th>
                <th scope="col" class="px-4 py-3">Acción</th>
                <th scope="col" class="px-4 py-3">Ruta</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($logs as $log)
                <tr>
                    <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                    <td class="px-4 py-3 font-medium text-brand-950">{{ $log->actor_label }}</td>
                    <td class="px-4 py-3 text-slate-700">{{ $log->summary }}</td>
                    <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $log->method }} {{ $log->path }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">No hay registros que coincidan con el filtro.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $logs->links() }}</div>
@endsection
