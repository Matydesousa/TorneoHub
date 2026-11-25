@extends('layouts.public')
@section('title', 'General · '.\App\Models\GlobalSetting::tournamentTitle())
@section('content')
@php
    $tournamentTitle = \App\Models\GlobalSetting::tournamentTitle();
    $tournamentSubtitle = \App\Models\GlobalSetting::tournamentSubtitle();
    $tournamentDescription = \App\Models\GlobalSetting::tournamentDescription();
    $officialLabel = \App\Models\GlobalSetting::officialPublisherLabel();
    $canViewImages = ! $requireAuthForImages || auth()->check();
@endphp
<section class="rounded-xl bg-brand-900 p-6 text-white sm:p-8">
    <p class="text-xs font-semibold uppercase tracking-widest text-amber-300">{{ $teams->count() }} equipos · {{ $totalDisciplinesCount }} disciplinas · {{ $tournamentSubtitle }}</p>
    <h1 class="mt-3 text-2xl font-bold sm:text-3xl">{{ $tournamentTitle }}</h1>
    @if($tournamentDescription)
        <p class="mt-4 max-w-3xl text-sm leading-6 text-brand-100">{{ $tournamentDescription }}</p>
    @endif
</section>

<div class="mt-8 grid gap-6 lg:grid-cols-3">
    <section class="order-2 min-w-0 lg:order-1 lg:col-span-2" aria-labelledby="news-title">
        <h2 id="news-title" class="text-xl font-bold text-brand-950">Novedades del torneo</h2>

        @if($canPublish)
            @include('public.publication-composer')
        @endif

        <div class="mt-5 flex flex-col gap-4">
            @forelse($publications as $publication)
                @php
                    $author = $publication->user->isOperator() ? $officialLabel : $publication->user->accountLabel();
                    $visibleMedia = $publication->mediaItems->reject(fn ($media) => $publicationVideosPaused && $media->type === 'video')->values();
                @endphp
                <article class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div class="p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold text-brand-950">{{ $author }}</span>
                            <div class="flex items-center gap-3 text-xs text-slate-500">
                                <time datetime="{{ $publication->created_at->toIso8601String() }}">{{ $publication->created_at->format('d/m/Y H:i') }}</time>
                                @if(auth()->user()?->isOperator() || (int) auth()->id() === (int) $publication->user_id)
                                    <form method="POST" action="{{ route('publications.destroy', $publication) }}" onsubmit="return confirm('¿Eliminar esta publicación?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="font-semibold text-red-700 hover:underline">Eliminar</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                        @if(trim((string) $publication->body) !== '')
                            <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $publication->body }}</p>
                        @endif
                    </div>

                    @if($publicationVideosPaused && $publication->mediaItems->contains('type', 'video'))
                        <p class="border-t border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-900">La reproducción de videos está pausada temporalmente por la organización.</p>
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
                <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">Todavía no hay publicaciones. Las novedades del certamen aparecerán acá.</div>
            @endforelse
        </div>
        <div class="mt-5">{{ $publications->links() }}</div>
    </section>

    <aside class="order-1 min-w-0 space-y-5 lg:order-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-bold text-brand-950">Tabla general</h2>
            <p class="mt-1 text-xs leading-5 text-slate-500">
                Los puntos se suman únicamente cuando cada disciplina finaliza ({{ $closedDisciplinesCount }}/{{ $totalDisciplinesCount }} finalizadas).
            </p>
            <x-general-standings :standings="$generalStandings" :teams="$teams" compact />
            <a href="{{ route('public.standings') }}" class="mt-4 inline-flex text-sm font-semibold text-brand-800 hover:underline">Ver todas las tablas →</a>
        </div>

        @if(auth()->user()?->isTeamManager() && auth()->user()->team)
            <div class="rounded-xl border border-brand-200 bg-brand-50 p-5">
                <h2 class="font-bold text-brand-950">{{ auth()->user()->team->name }}</h2>
                <p class="mt-1 text-xs leading-5 text-brand-900">Administrá los planteles e inscripciones de tu equipo.</p>
                <a href="{{ route('public.team', auth()->user()->team) }}" class="mt-3 inline-flex rounded-lg bg-brand-800 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-950">Ir a mi equipo →</a>
            </div>
        @endif
    </aside>
</div>
@endsection
