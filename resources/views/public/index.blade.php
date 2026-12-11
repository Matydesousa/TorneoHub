@extends('layouts.public')
@section('title', 'General · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
@php
    $theme = app(\App\Services\ThemeService::class)->current();
    $heroStyle = $theme['hero_style'];
    $tournamentTitle = \App\Models\GlobalSetting::tournamentTitle();
    $tournamentSubtitle = \App\Models\GlobalSetting::tournamentSubtitle();
    $tournamentDescription = \App\Models\GlobalSetting::tournamentDescription();
    $officialLabel = \App\Models\GlobalSetting::officialPublisherLabel();
    $canViewImages = ! $requireAuthForImages || auth()->check();
    $isAdministrative = auth()->user()?->isOperator();
    $teamSingularLower = mb_strtolower($teamLabelSingular);
    $teamPluralLower = mb_strtolower($teamLabelPlural);
@endphp

@if($heroStyle === 'banner')
    <section class="th-card relative overflow-hidden bg-gradient-to-br from-brand-800 via-brand-900 to-brand-950 p-6 text-white shadow-sm sm:p-8">
        <div aria-hidden="true" class="pointer-events-none absolute -right-12 -top-12 h-48 w-48 rounded-full bg-accent-400/15 blur-3xl"></div>
        <div class="relative z-10">
            <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-accent-200 ring-1 ring-white/15">
                <span class="h-1.5 w-1.5 rounded-full bg-accent-400"></span>
                {{ $tournamentSubtitle }}@if($tournamentLocation) · {{ $tournamentLocation }}@endif
            </span>
            <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">{{ $tournamentTitle }}</h1>
            <p class="mt-3 max-w-2xl text-sm leading-6 text-brand-100">
                {{ $tournamentDescription ?: 'Toda la información del torneo en un solo lugar. Consultá el fixture, conocé los '.$teamPluralLower.' y compartí los momentos del certamen.' }}
            </p>
            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-white/10 pt-4 text-xs">
                <div class="flex flex-wrap items-center gap-2 font-medium text-brand-50">
                    <span class="rounded-full bg-white/10 px-3 py-1 ring-1 ring-white/15">{{ $teams->count() }} {{ $teams->count() === 1 ? $teamSingularLower : $teamPluralLower }}</span>
                    <span class="rounded-full bg-white/10 px-3 py-1 ring-1 ring-white/15">{{ $totalDisciplinesCount }} {{ $totalDisciplinesCount === 1 ? 'disciplina' : 'disciplinas' }}</span>
                    <span class="rounded-full bg-white/10 px-3 py-1 ring-1 ring-white/15">{{ $closedDisciplinesCount }}/{{ $totalDisciplinesCount }} finalizadas</span>
                </div>
                <a href="{{ route('public.fixture') }}" class="font-semibold text-accent-200 hover:text-white hover:underline">Explorar fixture →</a>
            </div>
        </div>
    </section>
@elseif($heroStyle === 'compact')
    <section class="th-card flex flex-wrap items-center justify-between gap-4 border border-slate-200 bg-white px-6 py-5">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">{{ $tournamentSubtitle }}@if($tournamentLocation) · {{ $tournamentLocation }}@endif</p>
            <h1 class="mt-1 text-2xl font-bold text-brand-950">{{ $tournamentTitle }}</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
            <span class="rounded-full bg-brand-50 px-3 py-1.5 text-brand-800">{{ $teams->count() }} {{ $teamPluralLower }}</span>
            <span class="rounded-full bg-slate-100 px-3 py-1.5 text-slate-700">{{ $totalDisciplinesCount }} disciplinas</span>
            <span class="rounded-full bg-accent-100 px-3 py-1.5 text-accent-900">{{ $closedDisciplinesCount }}/{{ $totalDisciplinesCount }} finalizadas</span>
        </div>
    </section>
@else
    <section class="th-card overflow-hidden border border-slate-200 bg-white">
        <div class="h-1.5 w-full bg-gradient-to-r from-brand-500 via-brand-600 to-accent-500"></div>
        <div class="grid gap-6 p-6 sm:p-8 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-600"></span>
                    {{ $tournamentSubtitle }}@if($tournamentLocation) · {{ $tournamentLocation }}@endif
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-brand-950 sm:text-3xl">{{ $tournamentTitle }}</h1>
                @if($tournamentDescription)
                    <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-600">{{ $tournamentDescription }}</p>
                @endif
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('public.fixture') }}" class="inline-flex items-center rounded-lg bg-brand-800 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-900">Explorar Fixture →</a>
                    <a href="{{ route('public.teams') }}" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-brand-800 hover:bg-brand-50">Ver {{ $teamLabelPlural }}</a>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-center">
                    <span class="tabular-nums block text-2xl font-extrabold text-brand-950">{{ $teams->count() }}</span>
                    <span class="mt-0.5 block text-[11px] font-semibold text-slate-500">{{ $teamLabelPlural }}</span>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-center">
                    <span class="tabular-nums block text-2xl font-extrabold text-brand-700">{{ $totalDisciplinesCount }}</span>
                    <span class="mt-0.5 block text-[11px] font-semibold text-slate-500">Disciplinas</span>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-center">
                    <span class="tabular-nums block text-2xl font-extrabold text-accent-700">{{ $closedDisciplinesCount }}/{{ $totalDisciplinesCount }}</span>
                    <span class="mt-0.5 block text-[11px] font-semibold text-slate-500">Finalizadas</span>
                </div>
            </div>
        </div>
    </section>
@endif

<div class="mt-8 grid grid-cols-1 gap-8 {{ $showPublications ? 'lg:grid-cols-3' : 'lg:grid-cols-2' }}">
    @if($showPublications)
    <section class="order-2 min-w-0 lg:order-1 lg:col-span-2" aria-labelledby="news-title">
        <h2 id="news-title" class="text-xl font-bold text-brand-950">Novedades del torneo</h2>
        <p class="mt-1 text-sm text-slate-500">Fotos, videos y novedades compartidas por los {{ $teamPluralLower }} y la organización.</p>

        @if($canPublish)
            @include('public.publication-composer')
        @endif

        <div class="mt-5 flex flex-col gap-5">
            @forelse($publications as $publication)
                @php
                    $author = $publication->user->isOperator() ? $officialLabel : $publication->user->accountLabel();
                    $authorColor = $publication->user->team?->color ?: '#0f766e';
                    $authorInitials = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $author) ?: 'TH', 0, 2));
                    $visibleMedia = $publication->mediaItems->reject(fn ($media) => $publicationVideosPaused && $media->type === 'video')->values();
                @endphp
                <article class="th-card overflow-hidden border border-slate-200/90 bg-white shadow-sm">
                    <div class="p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-extrabold text-white" style="background-color: {{ $publication->user->isOperator() ? 'rgb(var(--brand-700))' : $authorColor }}">
                                    {{ $authorInitials }}
                                </span>
                                <div>
                                    <span class="block text-sm font-bold text-brand-950">{{ $author }}</span>
                                    <time datetime="{{ $publication->created_at->toIso8601String() }}" class="block text-xs text-slate-500">{{ $publication->created_at->format('d/m/Y · H:i') }}</time>
                                </div>
                            </div>
                            @if(auth()->user()?->isOperator() || (int) auth()->id() === (int) $publication->user_id)
                                <form method="POST" action="{{ route('publications.destroy', $publication) }}" onsubmit="return confirm('¿Eliminar esta publicación?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="rounded-lg px-2.5 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">Eliminar</button>
                                </form>
                            @endif
                        </div>
                        @if(trim((string) $publication->body) !== '')
                            <p class="mt-3.5 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $publication->body }}</p>
                        @endif
                    </div>

                    @if($publicationVideosPaused && $publication->mediaItems->contains('type', 'video'))
                        <p class="border-t border-accent-200 bg-accent-50 px-5 py-4 text-sm text-accent-900">La reproducción de videos está pausada temporalmente por la organización. Las fotos y el texto siguen disponibles.</p>
                    @endif

                    @if($visibleMedia->isNotEmpty())
                        @php
                            $mediaCount = $visibleMedia->count();
                            $interactiveMedia = $canViewImages
                                ? $visibleMedia
                                : $visibleMedia->where('type', 'video')->values();
                            $galleryItems = $interactiveMedia->map(fn ($media) => [
                                'type' => $media->type,
                                'url' => route('publication-media.show', $media),
                                'description' => $media->description,
                                'fallback' => ($media->type === 'video' ? 'Video' : 'Imagen').' de '.$author,
                            ])->values();
                        @endphp
                        <div x-data="publicationGallery" class="border-t border-slate-100">
                            <script type="application/json" x-ref="items">@json($galleryItems, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>
                            <div class="grid gap-1 bg-slate-200 {{ $mediaCount === 1 ? 'grid-cols-1' : 'grid-cols-2' }}">
                                @foreach($visibleMedia->take(4) as $media)
                                    @php
                                        $mediaIndex = $loop->index;
                                        $isFeaturedThird = $mediaCount === 3 && $mediaIndex === 0;
                                        $isSingleImage = $mediaCount === 1 && $media->type === 'image';
                                    @endphp
                                    @if($media->type === 'image' && ! $canViewImages)
                                        <div @class([
                                            'relative flex flex-col items-center justify-center gap-2 overflow-hidden bg-brand-50 p-5 text-center',
                                            'col-span-2 aspect-[16/9]' => $isFeaturedThird,
                                            'min-h-48 w-full' => $isSingleImage,
                                            'aspect-square' => $mediaCount !== 1 && ! $isFeaturedThird,
                                        ])>
                                            <p class="text-sm font-semibold text-brand-950">Iniciar sesión para visualizar la imagen.</p>
                                            <p class="text-xs leading-5 text-slate-600">Contacte con el delegado de su equipo.</p>
                                            <a href="{{ route('login') }}" class="mt-1 inline-flex rounded-lg bg-brand-800 px-3.5 py-2 text-xs font-semibold text-white hover:bg-brand-950">Iniciar sesión</a>
                                            @if($mediaIndex === 3 && $mediaCount > 4)<span aria-hidden="true" class="pointer-events-none absolute right-2 top-2 rounded-full bg-slate-950/75 px-2.5 py-1 text-xs font-bold text-white">+{{ $mediaCount - 4 }}</span>@endif
                                        </div>
                                    @else
                                        @php
                                            $galleryIndex = $interactiveMedia->search(fn ($item) => $item->id === $media->id);
                                        @endphp
                                        <button type="button" @click="openAt({{ $galleryIndex }}, $el)" aria-label="{{ $media->type === 'video' ? 'Abrir video' : 'Ampliar imagen' }} {{ $mediaIndex + 1 }} de {{ $mediaCount }}" @class([
                                            'group relative overflow-hidden bg-slate-100',
                                            'col-span-2 aspect-[16/9]' => $isFeaturedThird,
                                            'flex max-h-[75vh] min-h-40 w-full items-center justify-center' => $isSingleImage,
                                            'aspect-[16/9]' => $mediaCount === 1 && ! $isSingleImage,
                                            'aspect-square' => $mediaCount !== 1 && ! $isFeaturedThird,
                                        ])>
                                            @if($media->type === 'video')
                                                <video aria-hidden="true" tabindex="-1" preload="metadata" muted class="h-full w-full bg-slate-900 object-contain" src="{{ route('publication-media.show', $media) }}"></video>
                                                <span aria-hidden="true" class="absolute inset-0 flex items-center justify-center"><span class="flex h-14 w-14 items-center justify-center rounded-full bg-slate-950/75 text-2xl text-white shadow-lg">▶</span></span>
                                            @else
                                                <img loading="lazy" @class([
                                                    'object-contain transition duration-200 group-hover:brightness-95',
                                                    'max-h-[75vh] w-full' => $isSingleImage,
                                                    'h-full w-full' => ! $isSingleImage,
                                                ]) src="{{ route('publication-media.show', ['publicationMedia' => $media]) }}" alt="{{ $media->description ?: 'Imagen de la publicación de '.$author }}">
                                            @endif
                                            @if($mediaIndex === 3 && $mediaCount > 4)<span aria-hidden="true" class="absolute inset-0 flex items-center justify-center bg-slate-950/65 text-2xl font-bold text-white">+{{ $mediaCount - 4 }}</span>@endif
                                        </button>
                                    @endif
                                @endforeach
                            </div>
                            @if($galleryItems->isNotEmpty())
                                @include('public.publication-dialog')
                            @endif
                        </div>
                    @endif
                </article>
            @empty
                <div class="th-card border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Todavía no hay publicaciones. Las novedades del certamen aparecerán acá.</div>
            @endforelse
        </div>
        <div class="mt-5">{{ $publications->links() }}</div>
    </section>
    @endif

    <aside class="order-1 min-w-0 {{ $showPublications ? 'lg:order-2' : 'lg:col-span-2 grid gap-6 md:grid-cols-2 items-start' }}">
        @if($showGeneralStandings)
        <div class="th-card border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-bold text-brand-950">Tabla general</h2>
                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-800">{{ $closedDisciplinesCount }}/{{ $totalDisciplinesCount }}</span>
            </div>
            <p class="mt-1 text-xs leading-5 text-slate-500">
                Seguí cómo va cada {{ $teamSingularLower }}. Los puntos se suman a la tabla general al finalizar cada disciplina.
            </p>
            <x-general-standings :standings="$generalStandings" :teams="$teams" compact />
            <a href="{{ route('public.standings') }}" class="mt-4 inline-flex w-full items-center justify-center rounded-lg border border-brand-800 px-4 py-2 text-sm font-semibold text-brand-800 hover:bg-brand-50">Ver todas las tablas</a>
        </div>
        @endif

        <div class="th-card {{ $showPublications && $showGeneralStandings ? 'mt-5' : '' }} border border-brand-200/80 bg-gradient-to-br from-brand-50/80 via-white to-accent-50/70 p-5">
            @if($isAdministrative)
                <span class="text-[11px] font-bold uppercase tracking-wider text-brand-700">Participación</span>
                <h2 class="mt-1 font-semibold text-brand-950">Inscripción de {{ $teamPluralLower }}</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">Cada {{ $teamSingularLower }} administra sus participantes desde {{ $teamLabelPlural }}. Podés revisar los planteles y aprobar documentación.</p>
                <a href="{{ route('public.teams') }}" class="mt-3 inline-block text-sm font-semibold text-brand-800 hover:underline">Revisar {{ $teamPluralLower }} →</a>
            @elseif(auth()->user()?->isTeamManager() && auth()->user()->team)
                <span class="text-[11px] font-bold uppercase tracking-wider text-brand-700">Tu espacio</span>
                <h2 class="mt-1 font-semibold text-brand-950">Tu {{ $teamSingularLower }}, en un solo lugar</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">Agregá los participantes de tu {{ $teamSingularLower }}, subí sus documentos y elegí quién juega en cada disciplina.</p>
                <a href="{{ route('public.team', auth()->user()->team) }}" class="mt-3 inline-block text-sm font-semibold text-brand-800 hover:underline">Ir a mi {{ $teamSingularLower }} →</a>
            @else
                <span class="text-[11px] font-bold uppercase tracking-wider text-brand-700">Comunidad</span>
                <h2 class="mt-1 font-semibold text-brand-950">Conocé a los {{ $teamPluralLower }}</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">{{ $teams->count() }} {{ $teams->count() === 1 ? $teamSingularLower : $teamPluralLower }}, {{ $totalDisciplinesCount }} disciplinas y un torneo para compartir. Entrá a cada {{ $teamSingularLower }} para conocer a sus participantes.</p>
                <a href="{{ route('public.teams') }}" class="mt-3 inline-block text-sm font-semibold text-brand-800 hover:underline">Ver {{ $teamPluralLower }} →</a>
            @endif
        </div>
    </aside>
</div>
@endsection
