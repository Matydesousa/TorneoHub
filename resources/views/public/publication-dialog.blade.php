<dialog x-ref="dialog" aria-modal="true" aria-label="Visor de archivos de la publicación" x-cloak x-show="isOpen" @cancel.prevent="close()" @close="if (isOpen && !$el.open) close()" @keydown.arrow-left.window="if (isOpen && zoom === 1 && items.length > 1) previous()" @keydown.arrow-right.window="if (isOpen && zoom === 1 && items.length > 1) next()" @click.self="close()" class="fixed inset-0 m-auto max-h-none w-[calc(100%-1.5rem)] max-w-5xl overflow-visible rounded-xl border-0 bg-transparent p-0 text-slate-800 backdrop:bg-slate-950/90 sm:w-[calc(100%-3rem)]">
    <section class="flex h-[calc(100dvh-1.5rem)] max-h-[56rem] w-full max-w-5xl flex-col overflow-hidden rounded-xl bg-white shadow-2xl sm:h-[calc(100dvh-3rem)]">
        <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
            <p class="text-sm font-semibold text-slate-700"><span x-text="index + 1"></span> de <span x-text="items.length"></span></p>
            <div x-show="currentItem()?.type === 'image'" class="flex items-center gap-2">
                <button type="button" @click="changeZoom(-0.25)" :disabled="zoom <= 1" aria-label="Reducir imagen" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-semibold text-brand-800 disabled:opacity-40">−</button>
                <span class="min-w-12 text-center text-sm text-slate-700" x-text="Math.round(zoom * 100) + '%'"></span>
                <button type="button" @click="changeZoom(0.25)" :disabled="zoom >= 4" aria-label="Ampliar imagen" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-semibold text-brand-800 disabled:opacity-40">+</button>
                <button type="button" @click="resetZoom()" :disabled="zoom === 1" class="rounded-lg px-3 py-1.5 text-sm font-semibold text-brand-800 disabled:opacity-40">Restablecer</button>
            </div>
            <button x-ref="closeButton" type="button" @click="close()" class="rounded-lg px-3 py-1.5 text-sm font-semibold text-slate-700 hover:bg-slate-100">Cerrar</button>
        </header>
        <div class="relative min-h-0 flex-1 overflow-hidden bg-slate-950">
            <div x-ref="imageViewport" x-show="currentItem()?.type === 'image'" tabindex="0" @resize.window.debounce.150ms="if (isOpen) fitImage($refs.galleryImage)" @pointerdown="startDrag($event)" @pointermove="moveDrag($event)" @pointerup="drag = null" @pointercancel="drag = null" class="absolute inset-0 h-full w-full overflow-auto overscroll-contain">
                <div class="flex min-h-full min-w-full w-max items-center justify-center">
                    <template x-if="currentItem()?.type === 'image'"><img x-ref="galleryImage" :src="currentItem().url" @load="fitImage($el)" :alt="currentItem().description || currentItem().fallback" draggable="false" :style="imageWidth ? { width: (imageWidth * zoom) + 'px', height: (imageHeight * zoom) + 'px' } : {}" class="max-w-none shrink-0 object-contain"></template>
                </div>
            </div>
            @unless($publicationVideosPaused)
                <template x-if="currentItem()?.type === 'video'"><video :src="currentItem().url" controls preload="metadata" class="h-full w-full bg-black object-contain"></video></template>
            @endunless
            <template x-if="items.length > 1">
                <div>
                    <button type="button" @click="previous()" aria-label="Archivo anterior" class="absolute left-2 top-1/2 -translate-y-1/2 rounded-full bg-white/90 px-4 py-3 text-xl font-bold text-brand-950 shadow">‹</button>
                    <button type="button" @click="next()" aria-label="Archivo siguiente" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-full bg-white/90 px-4 py-3 text-xl font-bold text-brand-950 shadow">›</button>
                </div>
            </template>
        </div>
        <p x-show="currentItem()?.description" x-text="currentItem()?.description" class="max-h-24 shrink-0 overflow-y-auto border-t border-slate-200 px-5 py-3 text-sm leading-6 text-slate-700"></p>
    </section>
</dialog>
