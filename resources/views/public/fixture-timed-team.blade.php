<section class="th-card border border-slate-200/80 bg-white p-5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('public.team', $team) }}" class="inline-flex items-center gap-2 font-extrabold text-slate-900 hover:text-brand-700 hover:underline">
            <span class="h-3 w-3 rounded-full" style="background-color: {{ $team->color ?: '#059669' }}"></span>
            <span>{{ $team->name }} ({{ $team->short_name }})</span>
        </a>
        <span class="tabular-nums rounded-full px-3 py-1 text-xs font-bold {{ $record && $record->is_confirmed ? 'bg-brand-50 text-brand-800' : 'bg-slate-100 text-slate-500' }}">
            @if($record && $record->is_confirmed)
                {{ $record->formattedOfficialTime() }}
                @if($record->rank_position) · Puesto {{ $record->rank_position }} @endif
            @else
                Sin tiempo confirmado
            @endif
        </span>
    </div>
    <p class="mt-2 text-xs text-slate-500">
        {{ $record?->scheduled_at ? 'Salida programada: '.$record->scheduled_at->format('d/m/Y H:i') : 'Horario a confirmar' }}
        @if($record && $record->is_confirmed)
            · Bruto {{ $record->formattedRawTime() }} · Penalización +{{ $record->formattedPenaltyTime() }}
        @endif
    </p>
    @if($record?->notes)
        <p class="mt-2 rounded-lg bg-slate-50 px-3 py-1.5 text-xs text-slate-600">{{ $record->notes }}</p>
    @endif

    @if($canManageFixture && ! $activeDiscipline->isClosed())
        <details class="mt-4 border-t border-slate-100 pt-2 text-sm">
            <summary class="text-xs font-bold text-brand-700">Cargar horario o tiempo</summary>
            <form method="POST" action="{{ route('timed-records.save', [$activeDiscipline, $team]) }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                @csrf
                <label class="text-xs sm:col-span-2">Fecha y horario de salida
                    <input type="datetime-local" name="scheduled_at" value="{{ $record?->scheduled_at?->format('Y-m-d\TH:i') }}" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                </label>

                <fieldset class="rounded-xl border border-slate-200 p-3">
                    <legend class="px-1 text-xs font-semibold text-slate-700">Tiempo bruto (HH:MM:SS)</legend>
                    <div class="mt-1 grid grid-cols-3 gap-2">
                        <label class="text-[11px]">Horas<input type="number" name="raw_hours" min="0" max="23" value="{{ $record?->rawHours() ?? 0 }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
                        <label class="text-[11px]">Minutos<input type="number" name="raw_minutes" min="0" max="59" value="{{ $record?->rawMinutes() ?? 0 }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
                        <label class="text-[11px]">Segundos<input type="number" name="raw_seconds" min="0" max="59" value="{{ $record?->rawSeconds() ?? 0 }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
                    </div>
                </fieldset>

                <fieldset class="rounded-xl border border-slate-200 p-3">
                    <legend class="px-1 text-xs font-semibold text-slate-700">Penalización (HH:MM:SS)</legend>
                    <div class="mt-1 grid grid-cols-3 gap-2">
                        <label class="text-[11px]">Horas<input type="number" name="penalty_hours" min="0" max="23" value="{{ $record?->penaltyHours() ?? 0 }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
                        <label class="text-[11px]">Minutos<input type="number" name="penalty_minutes" min="0" max="59" value="{{ $record?->penaltyMinutes() ?? 0 }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
                        <label class="text-[11px]">Segundos<input type="number" name="penalty_seconds" min="0" max="59" value="{{ $record?->penaltySeconds() ?? 0 }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
                    </div>
                </fieldset>

                <label class="text-xs sm:col-span-2">Observaciones
                    <input type="text" name="notes" value="{{ $record?->notes }}" maxlength="1000" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                </label>

                <div class="sm:col-span-2">
                    <button class="rounded-xl bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700">Guardar tiempo</button>
                </div>
            </form>
        </details>
    @endif
</section>
