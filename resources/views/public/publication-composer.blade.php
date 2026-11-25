<details id="publication-composer" @if($errors->hasAny(['body', 'media', 'media.*', 'media_descriptions.*'])) open @endif class="mt-4" x-data="publicationComposer()" @toggle="if ($el.open) $nextTick(() => resizePublicationText($refs.body))">
    <summary class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">
        Crear publicación
        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" d="M10 4v12M4 10h12"/></svg>
    </summary>

    <form method="POST" action="{{ route('publications.store') }}" enctype="multipart/form-data" @submit="if (!prepareSubmit()) $event.preventDefault()" class="th-card mt-3 border border-slate-200/80 bg-white p-5 shadow-sm">
        @csrf
        <label for="publication-body" class="block text-sm font-semibold text-slate-800">Compartir una novedad (texto opcional)</label>
        <textarea id="publication-body" x-ref="body" name="body" maxlength="3000" rows="4" @input="resizePublicationText($el)" class="mt-2 min-h-32 max-h-96 w-full resize-none overflow-y-auto rounded-xl border-slate-300 text-sm" placeholder="¿Qué está pasando en el torneo?">{{ old('body') }}</textarea>

        <div class="mt-4 space-y-3">
            <div @dragenter.prevent="dragActive = true" @dragover.prevent="dragActive = true" @dragleave.prevent="dragActive = false" @drop.prevent="dragActive = false; addFiles($event.dataTransfer.files)" :class="dragActive ? 'border-brand-600 bg-brand-50' : 'border-slate-300 bg-slate-50/70'" class="flex flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed px-4 py-5 text-center">
                <p class="text-sm font-semibold text-slate-900" x-text="files.length ? 'Agregar más fotos o videos' : 'Agregar fotos o videos (opcional)'"></p>
                <p class="text-xs text-slate-500">JPG, PNG, WEBP (hasta 10 MB c/u) o MP4/WEBM (hasta 50 MB c/u). Máximo total 150 MB.</p>
                <button type="button" :disabled="isProcessing || isSubmitting" @click="$refs.mediaInput.click()" class="rounded-xl border border-brand-600 bg-white px-4 py-2 text-xs font-semibold text-brand-700 hover:bg-brand-50">Elegir archivos</button>
                <input x-ref="mediaInput" type="file" name="media[]" multiple accept=".jpg,.jpeg,.png,.webp,.mp4,.webm" @change="addFiles($event.target.files)" class="sr-only">
            </div>

            <p x-cloak x-show="isProcessing" class="text-xs font-medium text-brand-700">Optimizando imágenes…</p>
            <div x-cloak x-show="errors.length" class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-800">
                <ul class="list-disc space-y-1 pl-4"><template x-for="error in errors" :key="error"><li x-text="error"></li></template></ul>
            </div>

            <div x-cloak x-show="files.length" class="space-y-2">
                <div class="flex items-center justify-between text-xs text-slate-600">
                    <span><strong x-text="files.length"></strong> archivo(s) · <span x-text="totalSize()"></span></span>
                    <button type="button" @click="clearFiles()" class="font-semibold text-red-700">Quitar todos</button>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <template x-for="item in files" :key="item.id">
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                            <div class="relative aspect-video bg-slate-100">
                                <img x-show="item.type === 'image'" :src="item.url" :alt="item.file.name" class="h-full w-full object-contain">
                                <video x-show="item.type === 'video'" :src="item.url" controls class="h-full w-full bg-slate-900 object-contain"></video>
                                <button type="button" @click="removeFile(item.id)" class="absolute right-2 top-2 rounded-full bg-slate-950/80 px-2.5 py-1 text-xs font-semibold text-white">Quitar</button>
                            </div>
                            <div class="p-2">
                                <input type="text" name="media_descriptions[]" x-model="item.description" maxlength="1000" placeholder="Descripción accesible (opcional)" class="w-full rounded-lg border-slate-300 text-xs">
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <div class="mt-4 flex justify-end border-t border-slate-100 pt-4">
            <button type="submit" :disabled="isSubmitting || isProcessing" class="rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-700 disabled:opacity-60">Publicar</button>
        </div>
    </form>
</details>
