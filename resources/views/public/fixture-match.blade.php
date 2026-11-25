@php
    $homeName = $match->homeTeam?->short_name ?? 'Equipo a definir';
    $awayName = $match->awayTeam?->short_name ?? 'Equipo a definir';
    $rules = $activeDiscipline->scoringRules();
@endphp
<article class="rounded-xl border border-slate-200 bg-white p-5">
    <p class="text-xs text-slate-500">
        {{ $match->stageLabel() }}
        · {{ $match->scheduled_at?->format('d/m/Y H:i') ?? 'Horario a confirmar' }}
        · {{ $match->location ?: $activeDiscipline->location ?: 'Lugar a confirmar' }}
    </p>

    <div class="mt-3 flex items-center justify-between gap-3">
        <span class="flex-1 font-semibold text-brand-950">{{ $homeName }}</span>
        <span class="rounded-lg bg-slate-100 px-4 py-2 text-lg font-bold text-brand-950">
            @if($activeDiscipline->isWinnerOnly())
                @if($match->winnerTeam)
                    <span class="text-xs font-bold text-brand-800 sm:text-sm">Ganó {{ $match->winnerTeam->short_name }}</span>
                @else
                    vs
                @endif
            @else
                {{ $match->home_score !== null && $match->away_score !== null ? $match->home_score.' – '.$match->away_score : 'vs' }}
            @endif
        </span>
        <span class="flex-1 text-right font-semibold text-brand-950">{{ $awayName }}</span>
    </div>

    <p class="mt-2 text-center text-xs text-slate-500">
        {{ $match->statusLabel() }}
        @if($match->hasResult() && $match->winnerTeam && ! $activeDiscipline->isWinnerOnly() && $match->home_score === $match->away_score)
            · Ganador en definición: {{ $match->winnerTeam->short_name }}
        @endif
    </p>

    @if($match->notes)
        <p class="mt-2 text-center text-xs text-slate-600">{{ $match->notes }}</p>
    @endif

    @if($match->homeTeam && $match->awayTeam)
        <details class="group mt-4 border-t border-slate-100 pt-3">
            <summary class="flex items-center justify-between text-sm font-semibold text-brand-800">
                <span>Ver titulares y suplentes</span>
                <span aria-hidden="true" class="text-lg transition group-open:rotate-180">⌄</span>
            </summary>
            <div class="mt-3 grid gap-4 lg:grid-cols-2">
                @include('public.match-roster', ['team' => $match->homeTeam, 'rosterGroups' => $fixtureRosters->get($match->home_team_id)])
                @include('public.match-roster', ['team' => $match->awayTeam, 'rosterGroups' => $fixtureRosters->get($match->away_team_id)])
            </div>
        </details>
    @endif

    @if($canManageFixture && ! $activeDiscipline->isClosed())
        <details class="mt-4 border-t border-slate-100 pt-3 text-sm">
            <summary class="font-medium text-brand-800">Editar encuentro o cargar resultado</summary>
            <form method="POST" action="{{ route('matches.update', $match) }}" class="mt-3 grid gap-3 sm:grid-cols-3">
                @csrf
                @method('PATCH')
                <label class="text-xs">Equipo local
                    <select name="home_team_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        <option value="">A definir</option>
                        @foreach($teams as $team)
                            <option value="{{ $team->id }}" @selected($match->home_team_id === $team->id)>{{ $team->short_name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs">Equipo visitante
                    <select name="away_team_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        <option value="">A definir</option>
                        @foreach($teams as $team)
                            <option value="{{ $team->id }}" @selected($match->away_team_id === $team->id)>{{ $team->short_name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs">Estado
                    <select name="status" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        @foreach(['scheduled' => 'Programado', 'in_progress' => 'En juego', 'completed' => 'Finalizado', 'cancelled' => 'Cancelado'] as $val => $lbl)
                            <option value="{{ $val }}" @selected($match->status === $val)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="text-xs">Día y horario
                    <input type="datetime-local" name="scheduled_at" value="{{ $match->scheduled_at?->format('Y-m-d\TH:i') }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                </label>
                <label class="text-xs sm:col-span-2">Lugar
                    <input type="text" name="location" value="{{ $match->location }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                </label>

                @if($activeDiscipline->isWinnerOnly())
                    <label class="text-xs sm:col-span-3">Equipo ganador
                        <select name="winner_team_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                            <option value="">Seleccionar ganador...</option>
                            @if($match->homeTeam)<option value="{{ $match->home_team_id }}" @selected($match->winner_team_id === $match->home_team_id)>{{ $homeName }}</option>@endif
                            @if($match->awayTeam)<option value="{{ $match->away_team_id }}" @selected($match->winner_team_id === $match->away_team_id)>{{ $awayName }}</option>@endif
                        </select>
                    </label>
                @else
                    <label class="text-xs">{{ $homeName }} ({{ $activeDiscipline->isSetsMatch() ? 'Sets ganados' : 'Puntos / Goles' }})
                        <input type="number" name="home_score" min="0" max="999" value="{{ $match->home_score }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    </label>
                    <label class="text-xs">{{ $awayName }} ({{ $activeDiscipline->isSetsMatch() ? 'Sets ganados' : 'Puntos / Goles' }})
                        <input type="number" name="away_score" min="0" max="999" value="{{ $match->away_score }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    </label>
                    <label class="text-xs">Ganador desempate / definición (opcional)
                        <select name="winner_team_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                            <option value="">Automático según marcador</option>
                            @if($match->homeTeam)<option value="{{ $match->home_team_id }}" @selected($match->winner_team_id === $match->home_team_id)>{{ $homeName }}</option>@endif
                            @if($match->awayTeam)<option value="{{ $match->away_team_id }}" @selected($match->winner_team_id === $match->away_team_id)>{{ $awayName }}</option>@endif
                        </select>
                    </label>

                    @if($activeDiscipline->isSetsMatch())
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 sm:col-span-3">
                            <p class="text-xs font-semibold text-brand-950">Detalle por set (opcional · al mejor de {{ $rules['best_of_sets'] }})</p>
                            <div class="mt-2 grid gap-2 sm:grid-cols-3">
                                @for($i = 0; $i < min(5, $rules['best_of_sets']); $i++)
                                    <div class="rounded border border-slate-200 bg-white p-2">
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
                    <input type="text" name="notes" value="{{ $match->notes }}" maxlength="1000" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                </label>

                <div class="flex flex-wrap items-center gap-3 sm:col-span-3">
                    <button class="rounded-lg bg-brand-800 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-950">Guardar cambios</button>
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
