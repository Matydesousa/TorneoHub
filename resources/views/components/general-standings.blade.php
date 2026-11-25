@props(['standings', 'teams', 'disciplines' => collect(), 'compact' => false])
@php
    $byTeam = $standings->keyBy('team_id');
    $orderedIds = $standings->pluck('team_id')->all();
    $orderedTeams = collect($orderedIds)
        ->map(fn ($id) => $teams->firstWhere('id', $id))
        ->filter()
        ->merge($teams->reject(fn ($team) => in_array($team->id, $orderedIds, true)));
@endphp
<div class="mt-3 overflow-x-auto">
    <table class="w-full text-left text-sm">
        <caption class="sr-only">Tabla general de posiciones del torneo</caption>
        <thead>
            <tr class="border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                <th scope="col" class="py-2 pr-2">#</th>
                <th scope="col" class="py-2 pr-3">Equipo</th>
                @if(! $compact)
                    @foreach($disciplines as $discipline)
                        <th scope="col" class="px-2 py-2 text-center">{{ \Illuminate\Support\Str::limit($discipline->name, 14) }}</th>
                    @endforeach
                @endif
                <th scope="col" class="py-2 pl-2 text-right">Pts</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($orderedTeams as $team)
                @php
                    $row = $byTeam->get($team->id);
                    $pos = $row && $row->total_points > 0 ? $row->position : null;
                @endphp
                <tr class="hover:bg-slate-50/70">
                    <td class="tabular-nums py-2.5 pr-2">
                        @if($pos === 1)
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-accent-400 text-xs font-extrabold text-slate-950">1</span>
                        @elseif($pos === 2)
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-slate-200 text-xs font-bold text-slate-800">2</span>
                        @elseif($pos === 3)
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-accent-100 text-xs font-bold text-accent-900">3</span>
                        @else
                            <span class="font-semibold text-slate-500">{{ $pos ?? '—' }}</span>
                        @endif
                    </td>
                    <td class="py-2.5 pr-3 font-semibold text-slate-900">
                        <a href="{{ route('public.team', $team) }}" class="inline-flex items-center gap-2 hover:text-brand-700 hover:underline">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $team->color ?: '#059669' }}"></span>
                            <span>{{ $team->short_name }}</span>
                        </a>
                    </td>
                    @if(! $compact)
                        @foreach($disciplines as $discipline)
                            @php
                                $pts = $row ? $row->pointsForDiscipline($discipline->id) : 0;
                            @endphp
                            <td class="tabular-nums px-2 py-2.5 text-center text-slate-600">{{ $discipline->isClosed() ? $pts : '—' }}</td>
                        @endforeach
                    @endif
                    <td class="tabular-nums py-2.5 pl-2 text-right font-extrabold text-brand-700">{{ $row?->total_points ?? 0 }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $compact ? 3 : 3 + $disciplines->count() }}" class="py-4 text-center text-slate-500">Todavía no hay equipos registrados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
