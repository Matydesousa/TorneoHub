@php
    $canViewImages = ! $requireAuthForImages || auth()->check();
    $canEditParticipant = $canManage && ($isOperator || (! $isTeamLocked && ! $discipline->is_roster_locked && ! $discipline->isClosed()));
    $statusLabels = [
        'approved' => ['label' => 'Aprobada', 'classes' => 'bg-brand-100 text-brand-900'],
        'pending' => ['label' => 'Pendiente', 'classes' => 'bg-accent-100 text-accent-900'],
        'rejected' => ['label' => 'Rechazada', 'classes' => 'bg-red-100 text-red-900'],
    ];
    $docStatus = $statusLabels[$participant->document_status] ?? $statusLabels['pending'];
@endphp
<details class="group py-3.5">
    <summary class="flex items-center gap-3 rounded-xl px-2">
        @if($canViewImages && $participant->photo_path)
            <img src="{{ route('participants.photo', $participant) }}" alt="Foto de {{ $participant->fullName() }}" loading="lazy" class="h-12 w-12 shrink-0 rounded-full bg-slate-100 object-cover">
        @else
            <span aria-hidden="true" class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-700">{{ $participant->initials() }}</span>
        @endif
        <span class="min-w-0 flex-1">
            <span class="block truncate text-sm font-bold text-slate-900">{{ $participant->fullName() }}</span>
            <span class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                <span>{{ $entry->is_starter ? 'Titular' : 'Suplente' }}</span>
                @if($entry->jersey_number)<span>· N.º {{ $entry->jersey_number }}</span>@endif
                @if($entry->role_position)<span>· {{ $entry->role_position }}</span>@endif
                @if($canViewPrivate)
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $docStatus['classes'] }}">{{ $documentLabel }}: {{ $docStatus['label'] }}</span>
                @endif
            </span>
        </span>
        <span class="shrink-0 text-xs font-bold text-brand-700">Ver detalle ⌄</span>
    </summary>

    <div class="mt-3 space-y-4 rounded-xl bg-slate-50 p-4 text-sm">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
            @if(! $canViewImages)
                <div class="flex max-w-xs flex-col gap-2 rounded-xl border border-brand-200 bg-white p-4 text-xs text-slate-600">
                    <p class="font-bold text-brand-950">Iniciar sesión para visualizar la imagen.</p>
                    <p>Contacte con el delegado de su equipo.</p>
                    <a href="{{ route('login') }}" class="self-start rounded-full bg-brand-600 px-3.5 py-1.5 font-semibold text-white">Iniciar sesión</a>
                </div>
            @elseif($participant->photo_path)
                <a href="{{ route('participants.photo', $participant) }}" target="_blank" rel="noopener">
                    <img src="{{ route('participants.photo', $participant) }}" alt="Foto de {{ $participant->fullName() }}" loading="lazy" class="h-28 w-28 rounded-xl bg-white object-cover shadow-sm">
                </a>
            @endif

            <div class="space-y-1">
                <p class="font-extrabold text-slate-900">{{ $participant->fullName() }}</p>
                <p class="text-slate-600">{{ $team->name }} · {{ $discipline->name }}</p>
                @if($participant->category)<p class="text-xs text-slate-500">Categoría: {{ $participant->category }}</p>@endif
                <p class="text-xs text-slate-500">{{ $entry->is_starter ? 'Titular' : 'Suplente' }}@if($entry->role_position) · {{ $entry->role_position }}@endif</p>
            </div>
        </div>

        @if($canViewPrivate)
            <div class="space-y-1 border-t border-slate-200 pt-3 text-xs text-slate-700">
                @if($participant->document_number)<p><strong>Documento:</strong> {{ $participant->document_number }}</p>@endif
                @if($participant->birth_date)<p><strong>Nacimiento:</strong> {{ $participant->birth_date->format('d/m/Y') }} ({{ $participant->age() }} años)</p>@endif
                @if($participant->gender)<p><strong>Género:</strong> {{ match($participant->gender) { 'F' => 'Femenino', 'M' => 'Masculino', default => 'Otro / No binario' } }}</p>@endif
                @if($participant->observations)<p><strong>Observaciones:</strong> {{ $participant->observations }}</p>@endif
                @if($participant->document_notes)<p><strong>Notas de revisión:</strong> {{ $participant->document_notes }}</p>@endif
                @if($participant->document_path)
                    <a href="{{ route('participants.document', $participant) }}" class="mt-2 inline-flex font-bold text-brand-700 underline">Descargar {{ $documentLabel }}</a>
                @endif
            </div>

            @if($isOperator)
                <form method="POST" action="{{ route('participants.review', $participant) }}" class="grid gap-3 border-t border-slate-200 pt-3 sm:grid-cols-2">
                    @csrf
                    <label class="text-xs">Estado de documentación
                        <select name="document_status" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                            <option value="pending" @selected($participant->document_status === 'pending')>Pendiente</option>
                            <option value="approved" @selected($participant->document_status === 'approved')>Aprobada</option>
                            <option value="rejected" @selected($participant->document_status === 'rejected')>Rechazada</option>
                        </select>
                    </label>
                    <label class="text-xs">Motivo u observación
                        <input type="text" name="document_notes" value="{{ $participant->document_notes }}" maxlength="1000" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                    </label>
                    <div>
                        <button class="rounded-xl bg-brand-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-brand-700">Guardar revisión</button>
                    </div>
                </form>
            @endif

            @if($canEditParticipant)
                <details class="border-t border-slate-200 pt-3">
                    <summary class="text-xs font-bold text-brand-700">Editar participante</summary>
                    <form method="POST" action="{{ route('participants.update', $participant) }}" enctype="multipart/form-data" class="mt-3 space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="discipline_id" value="{{ $discipline->id }}">
                        @include('roster.participant-fields', ['formPrefix' => 'edit-'.$discipline->id.'-'.$participant->id, 'participant' => $participant, 'entry' => $entry])
                        <button class="rounded-xl bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700">Guardar cambios</button>
                    </form>
                </details>

                <form method="POST" action="{{ route('rosters.remove', [$team, $discipline, $participant]) }}" onsubmit="return confirm('¿Retirar a {{ $participant->fullName() }} de {{ $discipline->name }}?')">
                    @csrf
                    @method('DELETE')
                    <button class="text-xs font-semibold text-red-700 hover:underline">Retirar de {{ $discipline->name }}</button>
                </form>
            @endif
        @endif
    </div>
</details>
