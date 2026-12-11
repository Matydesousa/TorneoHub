<section class="th-card border border-slate-200/80 bg-white p-6 shadow-sm">
    <h2 class="text-lg font-bold text-brand-950">Disciplinas y reglas</h2>
    <p class="mt-1 text-xs text-slate-500">Cada disciplina define su modalidad de puntuación, cupos de titulares/suplentes, requisitos opcionales de género, edad, categorías y roles obligatorios.</p>

    <details class="mt-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
        <summary class="text-sm font-semibold text-brand-800">+ Nueva disciplina</summary>
        <form method="POST" action="{{ route('admin.disciplines.store') }}" class="mt-3 grid gap-3 sm:grid-cols-4">
            @csrf
            <label class="text-xs sm:col-span-2">Nombre *<input type="text" name="name" required maxlength="120" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
            <label class="text-xs sm:col-span-2">Modalidad *
                <select name="competition_mode" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    @foreach(\App\Models\Discipline::MODES as $mode => $label)
                        <option value="{{ $mode }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-xs sm:col-span-2">Descripción (opcional)<input type="text" name="description" maxlength="500" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
            <label class="text-xs">Lugar<input type="text" name="location" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
            <label class="text-xs">Fecha / horario<input type="datetime-local" name="scheduled_at" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>

            <label class="text-xs">Pts victoria<input type="number" name="points_win" value="3" min="0" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
            <label class="text-xs">Pts empate<input type="number" name="points_draw" value="1" min="0" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
            <label class="text-xs">Pts derrota<input type="number" name="points_loss" value="0" min="0" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
            <label class="text-xs">Orden<input type="number" name="sort_order" value="0" min="0" max="999" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>

            <label class="text-xs">Mín. titulares *<input type="number" name="min_starters" value="5" min="1" required class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
            <label class="text-xs">Máx. titulares *<input type="number" name="max_starters" value="11" min="1" required class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
            <label class="text-xs">Mín. suplentes *<input type="number" name="min_substitutes" value="0" min="0" required class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
            <label class="text-xs">Máx. suplentes *<input type="number" name="max_substitutes" value="5" min="0" required class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>

            <label class="text-xs">Mín. femenino titular<input type="number" name="min_female_starters" value="0" min="0" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
            <label class="text-xs">Mín. masculino titular<input type="number" name="min_male_starters" value="0" min="0" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
            <label class="text-xs sm:col-span-2">Roles obligatorios (coma)<input type="text" name="required_roles" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="Ej.: Arquero, Capitán"></label>

            <label class="text-xs">Edad mín. (opcional)<input type="number" name="min_age" min="1" max="120" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="Sin mínimo"></label>
            <label class="text-xs">Edad máx. (opcional)<input type="number" name="max_age" min="1" max="120" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="Sin máximo"></label>
            <label class="text-xs sm:col-span-2">Categorías permitidas (opcional, coma)<input type="text" name="allowed_categories" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="Ej.: Sub-18, Juveniles, Mayores"></label>
            <label class="text-xs sm:col-span-4">Cupos por categoría en titulares (opcional)<input type="text" name="category_quotas" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="Ej.: Juveniles:2, Mayores:1-4, Senior:0-2 (formato Categoría:mín o Categoría:mín-máx)"></label>

            <div class="flex flex-wrap gap-4 text-xs sm:col-span-4">
                <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="has_final" value="1" class="rounded border-slate-300 text-brand-700"><span>Incluye Final</span></label>
                <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="has_third_place" value="1" class="rounded border-slate-300 text-brand-700"><span>Incluye 3.º puesto</span></label>
                <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="require_photo" value="1" class="rounded border-slate-300 text-brand-700"><span>Exigir foto</span></label>
                <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="require_document" value="1" class="rounded border-slate-300 text-brand-700"><span>Exigir documento</span></label>
            </div>
            <div class="sm:col-span-4"><button class="rounded-lg bg-brand-800 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-900">Crear disciplina</button></div>
        </form>
    </details>

    <div class="mt-4 divide-y divide-slate-100">
        @forelse($disciplines as $discipline)
            @php
                $rules = $discipline->rosterRules();
                $scoring = $discipline->scoringRules();
                $quotasText = $discipline->formatCategoryQuotas();
            @endphp
            <div class="space-y-2 py-3 text-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-semibold text-brand-950">{{ $discipline->name }}</span>
                        <span class="ml-2 text-xs text-slate-500">
                            {{ $discipline->competitionModeLabel() }} · Titulares {{ $rules['min_starters'] }}-{{ $rules['max_starters'] }} · Suplentes {{ $rules['min_substitutes'] }}-{{ $rules['max_substitutes'] }}
                            @if($rules['min_age'] || $rules['max_age'])
                                · Edad {{ $rules['min_age'] ?? '—' }}-{{ $rules['max_age'] ?? '—' }}
                            @endif
                            @if($rules['allowed_categories'] !== [])
                                · Categorías: {{ implode(', ', $rules['allowed_categories']) }}
                            @endif
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('admin.disciplines.toggle-roster-lock', $discipline) }}">
                            @csrf
                            <button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700">
                                {{ $discipline->is_roster_locked ? 'Habilitar planteles' : 'Bloquear planteles' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.disciplines.toggle-status', $discipline) }}">
                            @csrf
                            <button class="rounded-lg border px-3 py-1.5 text-xs font-semibold {{ $discipline->isClosed() ? 'border-amber-300 bg-amber-100 text-amber-900' : 'border-brand-700 text-brand-800' }}">
                                {{ $discipline->isClosed() ? 'Reabrir disciplina' : 'Finalizar y cerrar' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.disciplines.destroy', $discipline) }}" onsubmit="return confirm('¿Eliminar {{ $discipline->name }}?')">
                            @csrf
                            @method('DELETE')
                            <button class="text-xs font-semibold text-red-700 hover:underline">Eliminar</button>
                        </form>
                    </div>
                </div>
                <details class="text-xs">
                    <summary class="font-semibold text-brand-800">Editar reglas y configuración de {{ $discipline->name }}</summary>
                    <form method="POST" action="{{ route('admin.disciplines.update', $discipline) }}" class="mt-2 grid gap-3 rounded-lg bg-slate-50 p-3 sm:grid-cols-4">
                        @csrf
                        @method('PUT')
                        <label class="text-xs sm:col-span-2">Nombre *<input type="text" name="name" value="{{ $discipline->name }}" required class="mt-1 w-full rounded-lg border-slate-300 text-xs"></label>
                        <label class="text-xs sm:col-span-2">Modalidad *
                            <select name="competition_mode" class="mt-1 w-full rounded-lg border-slate-300 text-xs">
                                @foreach(\App\Models\Discipline::MODES as $mode => $label)
                                    <option value="{{ $mode }}" @selected($discipline->competition_mode === $mode)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-xs sm:col-span-2">Descripción<input type="text" name="description" value="{{ $discipline->description }}" maxlength="500" class="mt-1 w-full rounded-lg border-slate-300 text-xs"></label>
                        <label class="text-xs">Lugar<input type="text" name="location" value="{{ $discipline->location }}" class="mt-1 w-full rounded-lg border-slate-300 text-xs"></label>
                        <label class="text-xs">Fecha / horario<input type="datetime-local" name="scheduled_at" value="{{ $discipline->scheduled_at?->format('Y-m-d\TH:i') }}" class="mt-1 w-full rounded-lg border-slate-300 text-xs"></label>

                        <label class="text-xs">Pts victoria<input type="number" name="points_win" value="{{ $scoring['points_win'] }}" class="mt-1 w-full rounded-lg border-slate-300 text-xs"></label>
                        <label class="text-xs">Pts empate<input type="number" name="points_draw" value="{{ $scoring['points_draw'] }}" class="mt-1 w-full rounded-lg border-slate-300 text-xs"></label>
                        <label class="text-xs">Pts derrota<input type="number" name="points_loss" value="{{ $scoring['points_loss'] }}" class="mt-1 w-full rounded-lg border-slate-300 text-xs"></label>
                        <label class="text-xs">Orden<input type="number" name="sort_order" value="{{ $discipline->sort_order }}" min="0" max="999" class="mt-1 w-full rounded-lg border-slate-300 text-xs"></label>

                        <label class="text-xs">Al mejor de (sets)<input type="number" name="best_of_sets" value="{{ $scoring['best_of_sets'] }}" min="1" max="9" class="mt-1 w-full rounded-lg border-slate-300 text-xs"></label>
                        <label class="text-xs">Puntos por set<input type="number" name="sets_target" value="{{ $scoring['sets_target'] }}" min="1" max="100" class="mt-1 w-full rounded-lg border-slate-300 text-xs"></label>
                        <label class="text-xs">Mín. titulares<input type="number" name="min_starters" value="{{ $rules['min_starters'] }}" required class="mt-1 w-full rounded-lg border-slate-300 text-xs"></label>
                        <label class="text-xs">Máx. titulares<input type="number" name="max_starters" value="{{ $rules['max_starters'] }}" required class="mt-1 w-full rounded-lg border-slate-300 text-xs"></label>

                        <label class="text-xs">Mín. suplentes<input type="number" name="min_substitutes" value="{{ $rules['min_substitutes'] }}" required class="mt-1 w-full rounded-lg border-slate-300 text-xs"></label>
                        <label class="text-xs">Máx. suplentes<input type="number" name="max_substitutes" value="{{ $rules['max_substitutes'] }}" required class="mt-1 w-full rounded-lg border-slate-300 text-xs"></label>
                        <label class="text-xs">Mín. fem. titular<input type="number" name="min_female_starters" value="{{ $rules['min_female_starters'] }}" class="mt-1 w-full rounded-lg border-slate-300 text-xs"></label>
                        <label class="text-xs">Mín. masc. titular<input type="number" name="min_male_starters" value="{{ $rules['min_male_starters'] }}" class="mt-1 w-full rounded-lg border-slate-300 text-xs"></label>

                        <label class="text-xs sm:col-span-2">Roles obligatorios (coma)<input type="text" name="required_roles" value="{{ implode(', ', $rules['required_roles']) }}" class="mt-1 w-full rounded-lg border-slate-300 text-xs"></label>
                        <label class="text-xs">Edad mín.<input type="number" name="min_age" min="1" max="120" value="{{ $rules['min_age'] }}" class="mt-1 w-full rounded-lg border-slate-300 text-xs" placeholder="Sin mínimo"></label>
                        <label class="text-xs">Edad máx.<input type="number" name="max_age" min="1" max="120" value="{{ $rules['max_age'] }}" class="mt-1 w-full rounded-lg border-slate-300 text-xs" placeholder="Sin máximo"></label>

                        <label class="text-xs sm:col-span-2">Categorías permitidas (coma)<input type="text" name="allowed_categories" value="{{ implode(', ', $rules['allowed_categories']) }}" class="mt-1 w-full rounded-lg border-slate-300 text-xs" placeholder="Ej.: Juveniles, Mayores"></label>
                        <label class="text-xs sm:col-span-2">Cupos por categoría (titulares)<input type="text" name="category_quotas" value="{{ $quotasText }}" class="mt-1 w-full rounded-lg border-slate-300 text-xs" placeholder="Ej.: Juveniles:2, Mayores:1-4"></label>

                        <div class="flex flex-wrap gap-3 text-xs sm:col-span-4">
                            <label class="inline-flex items-center gap-1"><input type="checkbox" name="has_final" value="1" @checked($scoring['has_final'])><span>Final</span></label>
                            <label class="inline-flex items-center gap-1"><input type="checkbox" name="has_third_place" value="1" @checked($scoring['has_third_place'])><span>3.º puesto</span></label>
                            <label class="inline-flex items-center gap-1"><input type="checkbox" name="require_photo" value="1" @checked($rules['require_photo'])><span>Foto obligatoria</span></label>
                            <label class="inline-flex items-center gap-1"><input type="checkbox" name="require_document" value="1" @checked($rules['require_document'])><span>Documento obligatorio</span></label>
                        </div>
                        <div class="sm:col-span-4"><button class="rounded-lg bg-brand-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-900">Guardar cambios</button></div>
                    </form>
                </details>
            </div>
        @empty
            <p class="py-3 text-sm text-slate-500">Todavía no hay disciplinas creadas.</p>
        @endforelse
    </div>
</section>
