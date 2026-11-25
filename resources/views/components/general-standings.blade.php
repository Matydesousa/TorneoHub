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
            <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
                <th scope="col" class="py-2 pr-2">#</th>
                <th scope="col" class="py-2 pr-3">Equipo</th>
                @if(! $compact)
                    @foreach($disciplines as $discipline)
                        <th scope="col" class="py-2 px-2 text-center">{{ \Illuminate\Support\Str::limit($discipline->name, 14) }}</th>
                    @endforeach
                @endif
                <th scope="col" class="py-2 pl-2 text-right">Pts</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($orderedTeams as $team)
                @php
                    $row = $byTeam->get($team->id);
                @endphp
                <tr>
                    <td class="py-2 pr-2 font-semibold text-slate-500">{{ $row && $row->total_points > 0 ? $row->position : '—' }}</td>
                    <td class="py-2 pr-3 font-medium text-brand-950">
                        <a href="{{ route('public.team', $team) }}" class="hover:underline">{{ $team->short_name }}</a>
                    </td>
                    @if(! $compact)
                        @foreach($disciplines as $discipline)
                            @php
                                $pts = $row ? $row->pointsForDiscipline($discipline->id) : 0;
                            @endphp
                            <td class="py-2 px-2 text-center text-slate-600">{{ $discipline->isClosed() ? $pts : '—' }}</td>
                        @endforeach
                    @endif
                    <td class="py-2 pl-2 text-right font-bold text-brand-900">{{ $row?->total_points ?? 0 }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $compact ? 3 : 3 + $disciplines->count() }}" class="py-4 text-center text-slate-500">Todavía no hay equipos registrados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
