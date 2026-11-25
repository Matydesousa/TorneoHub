<section class="th-card border border-slate-200/80 bg-white p-6 shadow-sm">
    <h2 class="text-lg font-extrabold text-slate-900">Usuarios del sistema</h2>
    <p class="mt-1 text-xs text-slate-500">Administrá cuentas de delegados de equipo, mesa de control y administradores.</p>

    <details class="mt-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
        <summary class="text-sm font-semibold text-brand-800">+ Nuevo usuario</summary>
        <form method="POST" action="{{ route('admin.users.store') }}" class="mt-3 grid gap-3 sm:grid-cols-3">
            @csrf
            <label class="text-xs">Correo *<input type="email" name="email" required class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
            <label class="text-xs">Rol *
                <select name="role" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    <option value="team_manager">Delegado de equipo</option>
                    <option value="organizer">Mesa de control</option>
                    <option value="admin">Administrador</option>
                </select>
            </label>
            <label class="text-xs">Equipo (si es delegado)
                <select name="team_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    <option value="">Ninguno</option>
                    @foreach($teams as $team)
                        <option value="{{ $team->id }}">{{ $team->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-xs">Contraseña *<input type="password" name="password" required minlength="8" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
            <label class="text-xs">Confirmar contraseña *<input type="password" name="password_confirmation" required minlength="8" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
            <div class="flex items-end"><button class="rounded-lg bg-brand-800 px-4 py-2 text-xs font-semibold text-white">Crear usuario</button></div>
        </form>
    </details>

    <div class="mt-4 divide-y divide-slate-100">
        @foreach($users as $account)
            <div class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                <div>
                    <span class="font-semibold text-brand-950">{{ $account->accountLabel() }}</span>
                    <span class="ml-2 text-xs text-slate-500">{{ $account->email }} · {{ $account->roleLabel() }}</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if((int) auth()->id() !== (int) $account->id)
                        <form method="POST" action="{{ route('admin.users.impersonate', $account) }}">
                            @csrf
                            <button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-brand-800">Ingresar como</button>
                        </form>
                        <form method="POST" action="{{ route('admin.users.destroy', $account) }}" onsubmit="return confirm('¿Eliminar el usuario {{ $account->email }}?')">
                            @csrf
                            @method('DELETE')
                            <button class="text-xs font-semibold text-red-700 hover:underline">Eliminar</button>
                        </form>
                    @else
                        <span class="rounded-full bg-brand-100 px-2.5 py-0.5 text-xs font-semibold text-brand-900">Tu cuenta</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</section>
