@props(['discipline', 'standings', 'teams'])
@php
    $byTeam = $standings->keyBy('team_id');
    $orderedIds = $standings->pluck('team_id')->all();
    $orderedTeams = collect($orderedIds)
        ->map(fn ($id) => $teams->firstWhere('id', $id))
        ->filter()
        ->merge($teams->reject(fn ($team) => in_array($team->id, $orderedIds, true)));
@endphp
<div class="overflow-x-auto">
    <table class="w-full text-left text-sm">
        <caption class="sr-only">Posiciones de {{ $discipline->name }}</caption>
        <thead>
            <tr class="border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                <th scope="col" class="py-2 pr-2">#</th>
                <th scope="col" class="py-2 pr-3">Equipo</th>
                @if($discipline->isTimedTrial())
                    <th scope="col" class="px-2 py-2 text-right">Tiempo oficial</th>
                    <th scope="col" class="px-2 py-2 text-right">Penalización</th>
                @else
                    <th scope="col" class="px-2 py-2 text-center">PJ</th>
                    <th scope="col" class="px-2 py-2 text-center">PG</th>
                    @if(! $discipline->isSetsMatch() && ! $discipline->isWinnerOnly())
                        <th scope="col" class="px-2 py-2 text-center">PE</th>
                    @endif
                    <th scope="col" class="px-2 py-2 text-center">PP</th>
                    @if(! $discipline->isWinnerOnly())
                        <th scope="col" class="px-2 py-2 text-center">Dif</th>
                    @endif
                    <th scope="col" class="px-2 py-2 text-right">Pts</th>
                @endif
                <th scope="col" class="py-2 pl-2 text-right">Gral</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($orderedTeams as $team)
                @php
                    $row = $byTeam->get($team->id);
                    $sec = $row?->score_for;
                    $pen = $row?->score_against;
                @endphp
                <tr class="hover:bg-slate-50/70">
                    <td class="tabular-nums py-2.5 pr-2 font-semibold text-slate-500">{{ $row?->position ?? '—' }}</td>
                    <td class="py-2.5 pr-3 font-semibold text-slate-900">
                        <span class="inline-flex items-center gap-2">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $team->color ?: '#059669' }}"></span>
                            <span>{{ $team->short_name }}</span>
                        </span>
                    </td>
                    @if($discipline->isTimedTrial())
                        <td class="tabular-nums px-2 py-2.5 text-right font-mono font-semibold">{{ $sec ? sprintf('%02d:%02d:%02d', intdiv($sec, 3600), intdiv($sec % 3600, 60), $sec % 60) : '—' }}</td>
                        <td class="tabular-nums px-2 py-2.5 text-right font-mono text-slate-500">{{ $pen !== null && $sec ? sprintf('%02d:%02d:%02d', intdiv($pen, 3600), intdiv($pen % 3600, 60), $pen % 60) : '—' }}</td>
                    @else
                        <td class="tabular-nums px-2 py-2.5 text-center">{{ $row?->played ?? 0 }}</td>
                        <td class="tabular-nums px-2 py-2.5 text-center">{{ $row?->won ?? 0 }}</td>
                        @if(! $discipline->isSetsMatch() && ! $discipline->isWinnerOnly())
                            <td class="tabular-nums px-2 py-2.5 text-center">{{ $row?->drawn ?? 0 }}</td>
                        @endif
                        <td class="tabular-nums px-2 py-2.5 text-center">{{ $row?->lost ?? 0 }}</td>
                        @if(! $discipline->isWinnerOnly())
                            <td class="tabular-nums px-2 py-2.5 text-center">{{ $row?->score_diff ?? 0 }}</td>
                        @endif
                        <td class="tabular-nums px-2 py-2.5 text-right font-extrabold text-brand-700">{{ $row?->points ?? 0 }}</td>
                    @endif
                    <td class="tabular-nums py-2.5 pl-2 text-right text-xs font-semibold text-slate-500">{{ $row?->tournament_points ?? 0 }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="py-4 text-center text-slate-500">Todavía no hay equipos registrados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
