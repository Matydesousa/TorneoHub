@props(['id', 'name', 'label', 'kind' => 'document', 'accept' => '.pdf,.jpg,.jpeg,.png,.webp', 'maxBytes' => 10485760, 'maxLabel' => '10 MB', 'existingUrl' => null])
@php
    $allowedTypes = $kind === 'photo'
        ? ['image/jpeg', 'image/png', 'image/webp']
        : ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
    $allowedExtensions = $kind === 'photo'
        ? ['jpg', 'jpeg', 'png', 'webp']
        : ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
@endphp
<div x-data="singleFileUpload({ allowedTypes: @js($allowedTypes), allowedExtensions: @js($allowedExtensions), maxBytes: {{ $maxBytes }}, maxLabel: '{{ $maxLabel }}' })" class="space-y-2">
    <label for="{{ $id }}" class="block text-xs font-semibold text-slate-700">{{ $label }}</label>
    <div @dragenter.prevent="dragActive = true" @dragover.prevent="dragActive = true" @dragleave.prevent="dragActive = false" @drop.prevent="dragActive = false; chooseFile($event.dataTransfer.files)" :class="dragActive ? 'border-brand-600 bg-brand-50' : 'border-slate-300 bg-white'" class="rounded-lg border border-dashed p-3 text-center">
        <input x-ref="input" id="{{ $id }}" type="file" name="{{ $name }}" accept="{{ $accept }}" @change="chooseFile($event.target.files)" class="sr-only">
        <button type="button" @click="$refs.input.click()" class="rounded-lg border border-brand-700 bg-white px-3 py-1.5 text-xs font-semibold text-brand-800 hover:bg-brand-50">Elegir archivo</button>
        <span class="ml-2 text-xs text-slate-500">Máximo {{ $maxLabel }}</span>
    </div>
    <p x-cloak x-show="clientError" x-text="clientError" class="text-xs text-red-700"></p>
    <div x-cloak x-show="file" class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 p-2 text-xs">
        <div class="flex min-w-0 items-center gap-2">
            <img x-show="isImage() && previewUrl" :src="previewUrl" alt="Vista previa" class="h-12 w-12 rounded object-cover">
            <span x-text="file?.name" class="truncate font-medium"></span>
        </div>
        <button type="button" @click="clearFile()" class="text-xs font-semibold text-red-700">Quitar</button>
    </div>
    @if($existingUrl)
        <p class="text-xs text-slate-500">Ya hay un archivo cargado. Podés subir uno nuevo para reemplazarlo.</p>
    @endif
</div>
