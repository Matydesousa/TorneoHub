<section class="th-card border border-slate-200/80 bg-white p-6 shadow-sm">
    <h2 class="text-lg font-extrabold text-slate-900">Información general, puntos y privacidad</h2>
    <form method="POST" action="{{ route('admin.settings.update') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
        @csrf
        <label class="text-xs">Título del torneo *
            <input type="text" name="tournament_title" value="{{ old('tournament_title', $settings['tournament_title']) }}" required maxlength="120" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
        </label>
        <label class="text-xs">Subtítulo *
            <input type="text" name="tournament_subtitle" value="{{ old('tournament_subtitle', $settings['tournament_subtitle']) }}" required maxlength="160" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
        </label>
        <label class="text-xs">Nombre de la organización *
            <input type="text" name="organization_name" value="{{ old('organization_name', $settings['organization_name']) }}" required maxlength="120" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
        </label>
        <label class="text-xs">Nombre público en publicaciones oficiales *
            <input type="text" name="official_publisher_label" value="{{ old('official_publisher_label', $settings['official_publisher_label']) }}" required maxlength="80" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
        </label>
        <label class="text-xs sm:col-span-2">Descripción en portada
            <textarea name="tournament_description" rows="2" maxlength="1000" class="mt-1 w-full rounded-lg border-slate-300 text-sm">{{ old('tournament_description', $settings['tournament_description']) }}</textarea>
        </label>
        <label class="text-xs">Puntos generales por puesto (1.º, 2.º, 3.º... separados por coma) *
            <input type="text" name="general_points_scheme" value="{{ old('general_points_scheme', $settings['general_points_scheme']) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="100, 75, 50, 25, 10">
        </label>
        <label class="text-xs">Límite total de inscripciones por equipo (opcional)
            <input type="number" name="max_registrations_per_team" min="1" max="5000" value="{{ old('max_registrations_per_team', $settings['max_registrations_per_team']) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="Sin límite global">
        </label>
        <label class="text-xs">Fecha límite de inscripciones (opcional)
            <input type="datetime-local" name="registration_deadline" value="{{ old('registration_deadline', $settings['registration_deadline']) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
        </label>
        <label class="text-xs">Etiqueta del documento adjunto *
            <input type="text" name="participant_document_label" value="{{ old('participant_document_label', $settings['participant_document_label']) }}" required maxlength="80" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="Apto médico / Deslinde">
        </label>

        <div class="flex flex-col gap-2 rounded-lg bg-slate-50 p-3 text-xs sm:col-span-2">
            <label class="inline-flex items-center gap-2 font-medium text-slate-700">
                <input type="checkbox" name="require_auth_for_images" value="1" @checked($settings['require_auth_for_images']) class="rounded border-slate-300 text-brand-700">
                <span>Exigir iniciar sesión para visualizar imágenes de publicaciones y fotos de perfil</span>
            </label>
            <label class="inline-flex items-center gap-2 font-medium text-slate-700">
                <input type="checkbox" name="require_participant_document" value="1" @checked($settings['require_participant_document']) class="rounded border-slate-300 text-brand-700">
                <span>Exigir documentación adjunta aprobada en todas las disciplinas</span>
            </label>
            <label class="inline-flex items-center gap-2 font-medium text-slate-700">
                <input type="checkbox" name="publication_videos_paused" value="1" @checked($settings['publication_videos_paused']) class="rounded border-slate-300 text-brand-700">
                <span>Pausar reproducción de videos en General</span>
            </label>
        </div>

        <div class="sm:col-span-2">
            <button class="rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">Guardar configuración general</button>
        </div>
    </form>
</section>
