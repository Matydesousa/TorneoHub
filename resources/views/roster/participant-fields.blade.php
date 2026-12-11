<div class="grid gap-3 sm:grid-cols-2">
    <label for="{{ $formPrefix }}-first_name" class="text-xs">Nombre *
        <input id="{{ $formPrefix }}-first_name" type="text" name="first_name" value="{{ $participant?->first_name }}" required maxlength="100" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
    </label>
    <label for="{{ $formPrefix }}-last_name" class="text-xs">Apellido *
        <input id="{{ $formPrefix }}-last_name" type="text" name="last_name" value="{{ $participant?->last_name }}" required maxlength="100" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
    </label>
    <label for="{{ $formPrefix }}-document_number" class="text-xs">N.º de documento / Identificador
        <input id="{{ $formPrefix }}-document_number" type="text" name="document_number" value="{{ $participant?->document_number }}" maxlength="40" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
    </label>
    <label for="{{ $formPrefix }}-birth_date" class="text-xs">Fecha de nacimiento
        <input id="{{ $formPrefix }}-birth_date" type="date" name="birth_date" value="{{ $participant?->birth_date?->format('Y-m-d') }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
    </label>
    <label for="{{ $formPrefix }}-gender" class="text-xs">Género
        <select id="{{ $formPrefix }}-gender" name="gender" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            <option value="">Sin especificar</option>
            <option value="F" @selected($participant?->gender === 'F')>Femenino</option>
            <option value="M" @selected($participant?->gender === 'M')>Masculino</option>
            <option value="X" @selected($participant?->gender === 'X')>Otro / No binario</option>
        </select>
    </label>
    @php
        $disciplineRules = isset($discipline) ? $discipline->rosterRules() : [];
        $suggestedCategories = collect($disciplineRules['allowed_categories'] ?? [])
            ->merge(collect($disciplineRules['category_quotas'] ?? [])->pluck('category'))
            ->filter()
            ->unique(static fn (string $c): string => mb_strtolower($c))
            ->values();
    @endphp
    <label for="{{ $formPrefix }}-category" class="text-xs">Categoría (opcional)
        <input id="{{ $formPrefix }}-category" type="text" name="category" value="{{ $participant?->category }}" maxlength="80" @if($suggestedCategories->isNotEmpty()) list="{{ $formPrefix }}-categories" @endif placeholder="{{ $suggestedCategories->isNotEmpty() ? $suggestedCategories->implode(', ') : 'Ej.: Mayores, Sub-20...' }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
        @if($suggestedCategories->isNotEmpty())
            <datalist id="{{ $formPrefix }}-categories">
                @foreach($suggestedCategories as $cat)
                    <option value="{{ $cat }}"></option>
                @endforeach
            </datalist>
        @endif
    </label>
    <label for="{{ $formPrefix }}-is_starter" class="text-xs">Condición en el plantel *
        <select id="{{ $formPrefix }}-is_starter" name="is_starter" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            <option value="1" @selected($entry ? $entry->is_starter : true)>Titular</option>
            <option value="0" @selected($entry ? ! $entry->is_starter : false)>Suplente</option>
        </select>
    </label>
    <div class="grid grid-cols-2 gap-2">
        <label for="{{ $formPrefix }}-jersey" class="text-xs">N.º camiseta
            <input id="{{ $formPrefix }}-jersey" type="number" name="jersey_number" min="0" max="999" value="{{ $entry?->jersey_number }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
        </label>
        <label for="{{ $formPrefix }}-role" class="text-xs">Rol / Puesto
            <input id="{{ $formPrefix }}-role" type="text" name="role_position" value="{{ $entry?->role_position }}" maxlength="80" placeholder="Ej.: Arquero" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
        </label>
    </div>
    <x-single-file-upload
        :id="$formPrefix.'-photo'"
        name="photo"
        label="Foto de perfil (JPG/PNG/WEBP)"
        kind="photo"
        accept=".jpg,.jpeg,.png,.webp"
        :max-bytes="4194304"
        max-label="4 MB"
        :existing-url="$participant?->photo_path ? route('participants.photo', $participant) : null"
    />
    <x-single-file-upload
        :id="$formPrefix.'-document'"
        name="document"
        :label="$documentLabel.' (PDF/JPG/PNG)'"
        kind="document"
        accept=".pdf,.jpg,.jpeg,.png,.webp"
        :max-bytes="10485760"
        max-label="10 MB"
        :existing-url="$participant?->document_path ? route('participants.document', $participant) : null"
    />
    <label for="{{ $formPrefix }}-observations" class="text-xs sm:col-span-2">Observaciones (opcional)
        <input id="{{ $formPrefix }}-observations" type="text" name="observations" value="{{ $participant?->observations }}" maxlength="1000" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
    </label>
</div>
