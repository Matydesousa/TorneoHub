@props(['standings', 'teams', 'disciplines' => collect(), 'compact' => false, 'labelledBy' => null])
@php
    $byTeam = $standings->keyBy('team_id');
    $orderedIds = $standings->pluck('team_id')->all();
    $orderedTeams = collect($orderedIds)
        ->map(fn ($id) => $teams->firstWhere('id', $id))
        ->filter()
        ->merge($teams->reject(fn ($team) => in_array($team->id, $orderedIds, true)));
@endphp
<div {{ $attributes->merge(['class' => 'min-w-0']) }}>
    @if($compact)
        @forelse($orderedTeams as $team)
            @php
                $row = $byTeam->get($team->id);
                $pos = $row && $row->total_points > 0 ? $row->position : null;
            @endphp
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-3 text-sm">
                <a href="{{ route('public.team', $team) }}" class="inline-flex min-w-0 items-center gap-2 text-slate-800 hover:text-brand-800 hover:underline">
                    <span class="tabular-nums font-medium text-slate-500">{{ $pos ? $pos.'.' : '—' }}</span>
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $team->color ?: '#0f766e' }}"></span>
                    <span class="truncate">{{ $team->short_name }}</span>
                </a>
                <span class="tabular-nums shrink-0 font-bold text-brand-800">{{ $row?->total_points ?? 0 }} pts</span>
            </div>
        @empty
            <p class="mt-3 text-sm text-slate-500">Todavía no hay equipos registrados.</p>
        @endforelse
    @else
        <div class="mt-3 overflow-x-auto">
            <table @if($labelledBy) aria-labelledby="{{ $labelledBy }}" @endif class="w-full text-left text-sm">
                <caption class="sr-only">Tabla general de posiciones del torneo</caption>
                <thead class="text-xs text-slate-500">
                    <tr>
                        <th scope="col" class="py-2 pr-3">Puesto</th>
                        <th scope="col" class="px-2 py-2">Equipo</th>
                        @foreach($disciplines as $discipline)
                            <th scope="col" class="px-2 py-2 text-center">{{ \Illuminate\Support\Str::limit($discipline->name, 14) }}</th>
                        @endforeach
                        <th scope="col" class="py-2 pl-3 text-right">Puntos</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orderedTeams as $team)
                        @php
                            $row = $byTeam->get($team->id);
                            $pos = $row && $row->total_points > 0 ? $row->position : null;
                        @endphp
                        <tr class="border-t border-slate-100 hover:bg-slate-50/70">
                            <td class="tabular-nums py-3 pr-3 font-medium text-slate-700">{{ $pos ?? '—' }}</td>
                            <th scope="row" class="px-2 py-3 font-normal text-slate-900">
                                <a href="{{ route('public.team', $team) }}" class="inline-flex items-center gap-2 hover:text-brand-800 hover:underline">
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $team->color ?: '#0f766e' }}"></span>
                                    <span>{{ $team->short_name }}</span>
                                </a>
                            </th>
                            @foreach($disciplines as $discipline)
                                @php
                                    $pts = $row ? $row->pointsForDiscipline($discipline->id) : 0;
                                @endphp
                                <td class="tabular-nums px-2 py-3 text-center text-slate-600">{{ $discipline->isClosed() ? $pts : '—' }}</td>
                            @endforeach
                            <td class="tabular-nums py-3 pl-3 text-right font-bold text-brand-800">{{ $row?->total_points ?? 0 }} pts</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 3 + $disciplines->count() }}" class="py-4 text-center text-slate-500">Todavía no hay equipos registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
    @if($standings->isEmpty())
        <p class="mt-3 text-sm text-slate-500">Todavía no hay resultados para la tabla general.</p>
    @endif
</div>
