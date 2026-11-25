<section class="rounded-xl border border-slate-200 bg-white p-5">
    <h2 class="text-lg font-bold text-brand-950">Equipos participantes</h2>
    <p class="mt-1 text-xs text-slate-500">Creá o editá equipos y, si querés, generá automáticamente su cuenta de delegado.</p>

    <details class="mt-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
        <summary class="text-sm font-semibold text-brand-800">+ Nuevo equipo</summary>
        <form method="POST" action="{{ route('admin.teams.store') }}" class="mt-3 grid gap-3 sm:grid-cols-3">
            @csrf
            <label class="text-xs">Nombre completo *<input type="text" name="name" required maxlength="120" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
            <label class="text-xs">Nombre corto *<input type="text" name="short_name" required maxlength="40" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
            <label class="text-xs">Orden<input type="number" name="sort_order" value="0" min="0" max="999" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
            <label class="text-xs">Correo del delegado (opcional)<input type="email" name="manager_email" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="equipo@ejemplo.com"></label>
            <label class="text-xs">Contraseña inicial (opcional)<input type="password" name="manager_password" minlength="8" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
            <div class="flex items-end"><button class="rounded-lg bg-brand-800 px-4 py-2 text-xs font-semibold text-white">Crear equipo</button></div>
        </form>
    </details>

    <div class="mt-4 divide-y divide-slate-100">
        @forelse($teams as $team)
            <div class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                <div>
                    <span class="font-semibold text-brand-950">{{ $team->name }}</span>
                    <span class="ml-2 text-xs text-slate-500">({{ $team->short_name }}) · {{ $team->rosters_count }} inscripciones</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('admin.teams.toggle-lock', $team) }}">
                        @csrf
                        <input type="hidden" name="force" value="1">
                        <button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold {{ $team->is_locked ? 'bg-amber-100 text-amber-900' : 'text-brand-800' }}">
                            {{ $team->is_locked ? 'Reabrir inscripción' : 'Cerrar inscripción' }}
                        </button>
                    </form>
                    <details class="inline-block">
                        <summary class="px-2 py-1 text-xs font-semibold text-brand-800">Editar</summary>
                        <form method="POST" action="{{ route('admin.teams.update', $team) }}" class="mt-2 flex flex-wrap gap-2 rounded-lg bg-slate-50 p-3">
                            @csrf
                            @method('PUT')
                            <input type="text" name="name" value="{{ $team->name }}" required class="rounded-lg border-slate-300 text-xs">
                            <input type="text" name="short_name" value="{{ $team->short_name }}" required class="rounded-lg border-slate-300 text-xs">
                            <input type="number" name="sort_order" value="{{ $team->sort_order }}" class="w-20 rounded-lg border-slate-300 text-xs">
                            <button class="rounded-lg bg-brand-800 px-3 py-1.5 text-xs font-semibold text-white">Guardar</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('admin.teams.destroy', $team) }}" onsubmit="return confirm('¿Eliminar el equipo {{ $team->name }} y sus datos asociados?')">
                        @csrf
                        @method('DELETE')
                        <button class="text-xs font-semibold text-red-700 hover:underline">Eliminar</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="py-3 text-sm text-slate-500">Todavía no hay equipos creados.</p>
        @endforelse
    </div>
</section>
