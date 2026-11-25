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
@endphp

@if($heroStyle === 'banner')
    <section class="th-card relative overflow-hidden bg-gradient-to-br from-brand-700 via-brand-600 to-brand-800 p-6 text-white shadow-md sm:p-8">
        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-white ring-1 ring-white/25">
                    <span class="h-1.5 w-1.5 rounded-full bg-accent-400"></span>
                    {{ $tournamentSubtitle }}
                </span>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">{{ $tournamentTitle }}</h1>
                @if($tournamentDescription)
                    <p class="mt-3 text-sm leading-6 text-brand-50">{{ $tournamentDescription }}</p>
                @endif
            </div>
            <div class="flex flex-wrap gap-3">
                <div class="rounded-2xl bg-white/10 px-4 py-3 text-center ring-1 ring-white/20 backdrop-blur-sm">
                    <span class="tabular-nums block text-xl font-extrabold">{{ $teams->count() }}</span>
                    <span class="text-[11px] font-medium text-brand-100">Equipos</span>
                </div>
                <div class="rounded-2xl bg-white/10 px-4 py-3 text-center ring-1 ring-white/20 backdrop-blur-sm">
                    <span class="tabular-nums block text-xl font-extrabold">{{ $totalDisciplinesCount }}</span>
                    <span class="text-[11px] font-medium text-brand-100">Disciplinas</span>
                </div>
                <div class="rounded-2xl bg-white/10 px-4 py-3 text-center ring-1 ring-white/20 backdrop-blur-sm">
                    <span class="tabular-nums block text-xl font-extrabold">{{ $closedDisciplinesCount }}/{{ $totalDisciplinesCount }}</span>
                    <span class="text-[11px] font-medium text-brand-100">Finalizadas</span>
                </div>
            </div>
        </div>
    </section>
@elseif($heroStyle === 'compact')
    <section class="th-card flex flex-wrap items-center justify-between gap-4 border border-slate-200/80 bg-white px-6 py-5 shadow-sm">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">{{ $tournamentSubtitle }}</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">{{ $tournamentTitle }}</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
            <span class="rounded-full bg-brand-50 px-3 py-1.5 text-brand-800">{{ $teams->count() }} equipos</span>
            <span class="rounded-full bg-slate-100 px-3 py-1.5 text-slate-700">{{ $totalDisciplinesCount }} disciplinas</span>
            <span class="rounded-full bg-accent-100 px-3 py-1.5 text-accent-900">{{ $closedDisciplinesCount }}/{{ $totalDisciplinesCount }} finalizadas</span>
        </div>
    </section>
@else
    <section class="th-card overflow-hidden border border-slate-200/80 bg-white shadow-sm">
        <div class="h-1.5 w-full bg-gradient-to-r from-brand-500 via-brand-600 to-accent-500"></div>
        <div class="grid gap-6 p-6 sm:p-8 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-600"></span>
                    {{ $tournamentSubtitle }}
                </span>
                <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $tournamentTitle }}</h1>
                @if($tournamentDescription)
                    <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-600">{{ $tournamentDescription }}</p>
                @endif
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('public.fixture') }}" class="inline-flex items-center rounded-xl bg-brand-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-brand-700">Explorar Fixture →</a>
                    <a href="{{ route('public.teams') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:border-brand-400 hover:text-brand-700">Ver Equipos</a>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div class="rounded-2xl border border-slate-200/80 bg-slate-50 px-4 py-3 text-center">
                    <span class="tabular-nums block text-2xl font-extrabold text-slate-900">{{ $teams->count() }}</span>
                    <span class="mt-0.5 block text-[11px] font-semibold text-slate-500">Equipos</span>
                </div>
                <div class="rounded-2xl border border-slate-200/80 bg-slate-50 px-4 py-3 text-center">
                    <span class="tabular-nums block text-2xl font-extrabold text-brand-600">{{ $totalDisciplinesCount }}</span>
                    <span class="mt-0.5 block text-[11px] font-semibold text-slate-500">Disciplinas</span>
                </div>
                <div class="rounded-2xl border border-slate-200/80 bg-slate-50 px-4 py-3 text-center">
                    <span class="tabular-nums block text-2xl font-extrabold text-accent-700">{{ $closedDisciplinesCount }}/{{ $totalDisciplinesCount }}</span>
                    <span class="mt-0.5 block text-[11px] font-semibold text-slate-500">Finalizadas</span>
                </div>
            </div>
        </div>
    </section>
@endif

<div class="mt-8 grid gap-6 lg:grid-cols-3">
    <section class="order-2 min-w-0 lg:order-1 lg:col-span-2" aria-labelledby="news-title">
        <div class="flex items-center justify-between gap-3">
            <h2 id="news-title" class="text-xl font-extrabold tracking-tight text-slate-900">Novedades del torneo</h2>
        </div>

        @if($canPublish)
            @include('public.publication-composer')
        @endif

        <div class="mt-5 flex flex-col gap-4">
            @forelse($publications as $publication)
                @php
                    $author = $publication->user->isOperator() ? $officialLabel : $publication->user->accountLabel();
                    $authorColor = $publication->user->team?->color ?: '#059669';
                    $authorInitials = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $author) ?: 'TH', 0, 2));
                    $visibleMedia = $publication->mediaItems->reject(fn ($media) => $publicationVideosPaused && $media->type === 'video')->values();
                @endphp
                <article class="th-card overflow-hidden border border-slate-200/80 bg-white shadow-sm">
                    <div class="p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-extrabold text-white shadow-sm" style="background-color: {{ $publication->user->isOperator() ? 'rgb(var(--brand-600))' : $authorColor }}">
                                    {{ $authorInitials }}
                                </span>
                                <div>
                                    <span class="block text-sm font-bold text-slate-900">{{ $author }}</span>
                                    <time datetime="{{ $publication->created_at->toIso8601String() }}" class="block text-[11px] text-slate-500">{{ $publication->created_at->format('d/m/Y · H:i') }}</time>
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
                        <p class="border-t border-accent-400/40 bg-accent-100/70 px-5 py-3 text-sm text-accent-900">La reproducción de videos está pausada temporalmente por la organización.</p>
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
                            <div class="grid gap-1 bg-slate-100 {{ $mediaCount === 1 ? 'grid-cols-1' : 'grid-cols-2' }}">
                                @foreach($visibleMedia->take(4) as $media)
                                    @php
                                        $mediaIndex = $loop->index;
                                        $isFeaturedThird = $mediaCount === 3 && $mediaIndex === 0;
                                        $isSingleImage = $mediaCount === 1 && $media->type === 'image';
                                    @endphp
                                    @if($media->type === 'image' && ! $canViewImages)
                                        <div @class([
                                            'relative flex flex-col items-center justify-center gap-2 overflow-hidden bg-brand-50 p-6 text-center',
                                            'col-span-2 aspect-[16/9]' => $isFeaturedThird,
                                            'min-h-48 w-full' => $isSingleImage,
                                            'aspect-square' => $mediaCount !== 1 && ! $isFeaturedThird,
                                        ])>
                                            <p class="text-sm font-bold text-brand-950">Iniciar sesión para visualizar la imagen.</p>
                                            <p class="text-xs leading-5 text-slate-600">Contacte con el delegado de su equipo.</p>
                                            <a href="{{ route('login') }}" class="mt-1 inline-flex rounded-full bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700">Iniciar sesión</a>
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
                                                    'object-contain transition duration-200 group-hover:scale-[1.01]',
                                                    'max-h-[75vh] w-full' => $isSingleImage,
                                                    'h-full w-full' => ! $isSingleImage,
                                                ]) src="{{ route('publication-media.show', $media) }}" alt="{{ $media->description ?: 'Imagen de '.$author }}">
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

    <aside class="order-1 min-w-0 space-y-5 lg:order-2">
        <div class="th-card border border-slate-200/80 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-extrabold text-slate-900">Tabla general</h2>
                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700">{{ $closedDisciplinesCount }}/{{ $totalDisciplinesCount }}</span>
            </div>
            <p class="mt-1 text-xs leading-5 text-slate-500">
                Los puntos se suman únicamente cuando cada disciplina finaliza.
            </p>
            <x-general-standings :standings="$generalStandings" :teams="$teams" compact />
            <a href="{{ route('public.standings') }}" class="mt-4 inline-flex items-center text-xs font-bold text-brand-700 hover:text-brand-800 hover:underline">Ver todas las tablas →</a>
        </div>

        @if(auth()->user()?->isTeamManager() && auth()->user()->team)
            <div class="th-card border border-brand-200 bg-gradient-to-br from-brand-50 to-white p-5 shadow-sm">
                <span class="text-[11px] font-bold uppercase tracking-wider text-brand-700">Acceso rápido</span>
                <h2 class="mt-1 font-extrabold text-slate-900">{{ auth()->user()->team->name }}</h2>
                <p class="mt-1 text-xs leading-5 text-slate-600">Administrá los planteles e inscripciones de tu equipo.</p>
                <a href="{{ route('public.team', auth()->user()->team) }}" class="mt-3 inline-flex rounded-xl bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700">Ir a mi equipo →</a>
            </div>
        @endif
    </aside>
</div>
@endsection
