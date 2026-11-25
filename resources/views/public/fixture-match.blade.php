@php
    $homeName = $match->homeTeam?->short_name ?? 'Equipo a definir';
    $awayName = $match->awayTeam?->short_name ?? 'Equipo a definir';
    $homeColor = $match->homeTeam?->color ?: '#64748b';
    $awayColor = $match->awayTeam?->color ?: '#64748b';
    $rules = $activeDiscipline->scoringRules();
@endphp
<article class="th-card border border-slate-200/80 bg-white p-5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
        <span class="font-semibold">{{ $match->stageLabel() }}</span>
        <span @class([
            'rounded-full px-2.5 py-0.5 font-semibold',
            'bg-brand-100 text-brand-800' => $match->status === 'completed',
            'bg-accent-100 text-accent-900' => $match->status === 'in_progress',
            'bg-slate-100 text-slate-600' => $match->status === 'scheduled',
            'bg-red-100 text-red-700' => $match->status === 'cancelled',
        ])>{{ $match->statusLabel() }}</span>
    </div>

    <div class="mt-4 flex items-center justify-between gap-3">
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <span class="h-3 w-3 shrink-0 rounded-full" style="background-color: {{ $homeColor }}"></span>
            <span class="truncate text-sm font-bold text-slate-900 sm:text-base">{{ $homeName }}</span>
        </div>

        <span class="tabular-nums shrink-0 rounded-xl bg-slate-900 px-3.5 py-2 text-base font-extrabold text-white">
            @if($activeDiscipline->isWinnerOnly())
                @if($match->winnerTeam)
                    <span class="text-xs">Ganó {{ $match->winnerTeam->short_name }}</span>
                @else
                    vs
                @endif
            @else
                {{ $match->home_score !== null && $match->away_score !== null ? $match->home_score.' – '.$match->away_score : 'vs' }}
            @endif
        </span>

        <div class="flex min-w-0 flex-1 items-center justify-end gap-2 text-right">
            <span class="truncate text-sm font-bold text-slate-900 sm:text-base">{{ $awayName }}</span>
            <span class="h-3 w-3 shrink-0 rounded-full" style="background-color: {{ $awayColor }}"></span>
        </div>
    </div>

    <p class="mt-3 text-center text-xs text-slate-500">
        {{ $match->scheduled_at?->format('d/m/Y H:i') ?? 'Horario a confirmar' }}
        · {{ $match->location ?: $activeDiscipline->location ?: 'Lugar a confirmar' }}
        @if($match->hasResult() && $match->winnerTeam && ! $activeDiscipline->isWinnerOnly() && $match->home_score === $match->away_score)
            · Definición: {{ $match->winnerTeam->short_name }}
        @endif
    </p>

    @if($match->notes)
        <p class="mt-2 rounded-lg bg-slate-50 px-3 py-1.5 text-center text-xs text-slate-600">{{ $match->notes }}</p>
    @endif

    @if($match->homeTeam && $match->awayTeam)
        <details class="group mt-4 border-t border-slate-100 pt-2">
            <summary class="flex items-center justify-between text-xs font-bold text-brand-700">
                <span>Ver titulares y suplentes</span>
                <span aria-hidden="true" class="text-sm transition group-open:rotate-180">⌄</span>
            </summary>
            <div class="mt-3 grid gap-3">
                @include('public.match-roster', ['team' => $match->homeTeam, 'rosterGroups' => $fixtureRosters->get($match->home_team_id)])
                @include('public.match-roster', ['team' => $match->awayTeam, 'rosterGroups' => $fixtureRosters->get($match->away_team_id)])
            </div>
        </details>
    @endif

    @if($canManageFixture && ! $activeDiscipline->isClosed())
        <details class="mt-3 border-t border-slate-100 pt-2 text-sm">
            <summary class="text-xs font-bold text-slate-700">Editar encuentro o cargar resultado</summary>
            <form method="POST" action="{{ route('matches.update', $match) }}" class="mt-3 grid gap-3 sm:grid-cols-3">
                @csrf
                @method('PATCH')
                <label class="text-xs">Equipo local
                    <select name="home_team_id" class="mt-1 w-full rounded-xl border-slate-300 text-xs">
                        <option value="">A definir</option>
                        @foreach($teams as $team)
                            <option value="{{ $team->id }}" @selected($match->home_team_id === $team->id)>{{ $team->short_name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs">Equipo visitante
                    <select name="away_team_id" class="mt-1 w-full rounded-xl border-slate-300 text-xs">
                        <option value="">A definir</option>
                        @foreach($teams as $team)
                            <option value="{{ $team->id }}" @selected($match->away_team_id === $team->id)>{{ $team->short_name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs">Estado
                    <select name="status" class="mt-1 w-full rounded-xl border-slate-300 text-xs">
                        @foreach(['scheduled' => 'Programado', 'in_progress' => 'En juego', 'completed' => 'Finalizado', 'cancelled' => 'Cancelado'] as $val => $lbl)
                            <option value="{{ $val }}" @selected($match->status === $val)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="text-xs">Día y horario
                    <input type="datetime-local" name="scheduled_at" value="{{ $match->scheduled_at?->format('Y-m-d\TH:i') }}" class="mt-1 w-full rounded-xl border-slate-300 text-xs">
                </label>
                <label class="text-xs sm:col-span-2">Lugar
                    <input type="text" name="location" value="{{ $match->location }}" class="mt-1 w-full rounded-xl border-slate-300 text-xs">
                </label>

                @if($activeDiscipline->isWinnerOnly())
                    <label class="text-xs sm:col-span-3">Equipo ganador
                        <select name="winner_team_id" class="mt-1 w-full rounded-xl border-slate-300 text-xs">
                            <option value="">Seleccionar ganador...</option>
                            @if($match->homeTeam)<option value="{{ $match->home_team_id }}" @selected($match->winner_team_id === $match->home_team_id)>{{ $homeName }}</option>@endif
                            @if($match->awayTeam)<option value="{{ $match->away_team_id }}" @selected($match->winner_team_id === $match->away_team_id)>{{ $awayName }}</option>@endif
                        </select>
                    </label>
                @else
                    <label class="text-xs">{{ $homeName }} ({{ $activeDiscipline->isSetsMatch() ? 'Sets' : 'Pts/Goles' }})
                        <input type="number" name="home_score" min="0" max="999" value="{{ $match->home_score }}" class="mt-1 w-full rounded-xl border-slate-300 text-xs">
                    </label>
                    <label class="text-xs">{{ $awayName }} ({{ $activeDiscipline->isSetsMatch() ? 'Sets' : 'Pts/Goles' }})
                        <input type="number" name="away_score" min="0" max="999" value="{{ $match->away_score }}" class="mt-1 w-full rounded-xl border-slate-300 text-xs">
                    </label>
                    <label class="text-xs">Ganador definición (opcional)
                        <select name="winner_team_id" class="mt-1 w-full rounded-xl border-slate-300 text-xs">
                            <option value="">Automático</option>
                            @if($match->homeTeam)<option value="{{ $match->home_team_id }}" @selected($match->winner_team_id === $match->home_team_id)>{{ $homeName }}</option>@endif
                            @if($match->awayTeam)<option value="{{ $match->away_team_id }}" @selected($match->winner_team_id === $match->away_team_id)>{{ $awayName }}</option>@endif
                        </select>
                    </label>

                    @if($activeDiscipline->isSetsMatch())
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 sm:col-span-3">
                            <p class="text-xs font-semibold text-slate-800">Detalle por set (opcional · al mejor de {{ $rules['best_of_sets'] }})</p>
                            <div class="mt-2 grid gap-2 sm:grid-cols-3">
                                @for($i = 0; $i < min(5, $rules['best_of_sets']); $i++)
                                    <div class="rounded-lg border border-slate-200 bg-white p-2">
                                        <p class="text-[11px] font-semibold text-slate-600">Set {{ $i + 1 }}</p>
                                        <div class="mt-1 grid grid-cols-2 gap-1">
                                            <input type="number" name="sets_score[{{ $i }}][home]" min="0" max="99" value="{{ $match->sets_score[$i]['home'] ?? '' }}" placeholder="{{ $homeName }}" class="w-full rounded border-slate-300 text-xs">
                                            <input type="number" name="sets_score[{{ $i }}][away]" min="0" max="99" value="{{ $match->sets_score[$i]['away'] ?? '' }}" placeholder="{{ $awayName }}" class="w-full rounded border-slate-300 text-xs">
                                        </div>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    @endif
                @endif

                <label class="text-xs sm:col-span-3">Observaciones (opcional)
                    <input type="text" name="notes" value="{{ $match->notes }}" maxlength="1000" class="mt-1 w-full rounded-xl border-slate-300 text-xs">
                </label>

                <div class="sm:col-span-3">
                    <button class="rounded-xl bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700">Guardar cambios</button>
                </div>
            </form>

            <form method="POST" action="{{ route('matches.destroy', $match) }}" onsubmit="return confirm('¿Eliminar este encuentro?')" class="mt-2">
                @csrf
                @method('DELETE')
                <button class="text-xs font-semibold text-red-700 hover:underline">Eliminar encuentro</button>
            </form>
        </details>
    @endif
</article>
