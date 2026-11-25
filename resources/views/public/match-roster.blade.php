@php
    $starters = $rosterGroups['starters'] ?? collect();
    $substitutes = $rosterGroups['substitutes'] ?? collect();
    $canViewImages = ! ($requireAuthForImages ?? false) || auth()->check();
    $hasPhotos = $starters->contains(fn ($e) => filled($e->participant?->photo_path))
        || $substitutes->contains(fn ($e) => filled($e->participant?->photo_path));
@endphp
<section class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/70">
    <header class="flex items-center justify-between gap-2 border-b border-slate-200/80 bg-white px-4 py-2.5">
        <a href="{{ route('public.team', $team) }}" class="inline-flex items-center gap-2 text-sm font-bold text-slate-900 hover:text-brand-700 hover:underline">
            <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $team->color ?: '#059669' }}"></span>
            <span>{{ $team->short_name }}</span>
        </a>
        <span class="text-xs text-slate-500">{{ $starters->count() }} titulares · {{ $substitutes->count() }} suplentes</span>
    </header>

    <div class="flex flex-col gap-3 p-3.5">
        @if(! $canViewImages && $hasPhotos)
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-xs text-brand-900">
                <span>Iniciar sesión para visualizar la imagen. Contacte con el delegado de su equipo.</span>
                <a href="{{ route('login') }}" class="font-bold text-brand-700 underline">Iniciar sesión</a>
            </div>
        @endif

        @foreach(['Titulares' => $starters, 'Suplentes' => $substitutes] as $groupLabel => $entries)
            <div>
                <div class="flex items-center justify-between">
                    <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $groupLabel }}</h4>
                    <span class="rounded-full bg-white px-2 py-0.5 text-[11px] font-semibold text-slate-600">{{ $entries->count() }}</span>
                </div>
                <ol class="mt-1.5 flex flex-col gap-1.5">
                    @forelse($entries as $entry)
                        @php
                            $participant = $entry->participant;
                        @endphp
                        <li class="flex items-center gap-2.5 rounded-xl border border-slate-200/70 bg-white px-3 py-2">
                            @if($canViewImages && $participant->photo_path)
                                <img src="{{ route('participants.photo', $participant) }}" alt="Foto de {{ $participant->fullName() }}" loading="lazy" class="h-9 w-9 shrink-0 rounded-full bg-slate-100 object-cover">
                            @else
                                <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-800">{{ $participant->initials() }}</span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <span class="block truncate text-xs font-semibold text-slate-900">{{ $participant->fullName() }}</span>
                                @if($entry->jersey_number || $entry->role_position)
                                    <span class="block text-[11px] text-slate-500">
                                        @if($entry->jersey_number)N.º {{ $entry->jersey_number }}@endif
                                        @if($entry->jersey_number && $entry->role_position) · @endif
                                        {{ $entry->role_position }}
                                    </span>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="rounded-xl border border-dashed border-slate-200 bg-white px-3 py-2 text-xs text-slate-500">Sin {{ mb_strtolower($groupLabel) }} registrados.</li>
                    @endforelse
                </ol>
            </div>
        @endforeach
    </div>
</section>
