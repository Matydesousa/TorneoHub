<section class="th-card border border-slate-200/80 bg-white p-6 shadow-sm">
    <h2 class="text-lg font-bold text-brand-950">Información general, módulos y reglas del torneo</h2>
    <p class="mt-1 text-xs text-slate-500">Adaptá el nombre, sede, vocabulario, secciones visibles y reglas de privacidad para cualquier tipo de certamen.</p>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
        @csrf
        <label class="text-xs font-medium text-slate-700">Título del torneo *
            <input type="text" name="tournament_title" value="{{ old('tournament_title', $settings['tournament_title']) }}" required maxlength="120" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
        </label>
        <label class="text-xs font-medium text-slate-700">Subtítulo *
            <input type="text" name="tournament_subtitle" value="{{ old('tournament_subtitle', $settings['tournament_subtitle']) }}" required maxlength="160" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
        </label>
        <label class="text-xs font-medium text-slate-700">Nombre de la organización *
            <input type="text" name="organization_name" value="{{ old('organization_name', $settings['organization_name']) }}" required maxlength="120" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
        </label>
        <label class="text-xs font-medium text-slate-700">Nombre público en publicaciones oficiales *
            <input type="text" name="official_publisher_label" value="{{ old('official_publisher_label', $settings['official_publisher_label']) }}" required maxlength="80" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
        </label>
        <label class="text-xs font-medium text-slate-700">Sede / fecha del evento (opcional)
            <input type="text" name="tournament_location" value="{{ old('tournament_location', $settings['tournament_location']) }}" maxlength="160" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="Ej.: Polideportivo Municipal · Octubre 2026">
        </label>
        <div class="grid grid-cols-2 gap-3">
            <label class="text-xs font-medium text-slate-700">Llamar al equipo (singular)
                <input type="text" name="team_label_singular" value="{{ old('team_label_singular', $settings['team_label_singular']) }}" maxlength="40" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="Equipo / Club / Unidad">
            </label>
            <label class="text-xs font-medium text-slate-700">Llamar a los equipos (plural)
                <input type="text" name="team_label_plural" value="{{ old('team_label_plural', $settings['team_label_plural']) }}" maxlength="40" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="Equipos / Clubes / Unidades">
            </label>
        </div>
        <label class="text-xs font-medium text-slate-700 sm:col-span-2">Descripción en portada
            <textarea name="tournament_description" rows="2" maxlength="1000" class="mt-1 w-full rounded-lg border-slate-300 text-sm">{{ old('tournament_description', $settings['tournament_description']) }}</textarea>
        </label>
        <label class="text-xs font-medium text-slate-700 sm:col-span-2">Reglamento / notas generales del certamen (visible en Ayuda, opcional)
            <textarea name="tournament_rules_summary" rows="3" maxlength="3000" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="Ej.: Tolerancia de 10 minutos, desempate por diferencia de gol, uso obligatorio de canilleras...">{{ old('tournament_rules_summary', $settings['tournament_rules_summary']) }}</textarea>
        </label>
        <label class="text-xs font-medium text-slate-700">Puntos generales por puesto (1.º, 2.º, 3.º... separados por coma) *
            <input type="text" name="general_points_scheme" value="{{ old('general_points_scheme', $settings['general_points_scheme']) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="100, 75, 50, 25, 10">
        </label>
        <label class="text-xs font-medium text-slate-700">Límite total de inscripciones por equipo (opcional)
            <input type="number" name="max_registrations_per_team" min="1" max="5000" value="{{ old('max_registrations_per_team', $settings['max_registrations_per_team']) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="Sin límite global">
        </label>
        <label class="text-xs font-medium text-slate-700">Fecha límite de inscripciones (opcional)
            <input type="datetime-local" name="registration_deadline" value="{{ old('registration_deadline', $settings['registration_deadline']) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
        </label>
        <label class="text-xs font-medium text-slate-700">Etiqueta del documento adjunto *
            <input type="text" name="participant_document_label" value="{{ old('participant_document_label', $settings['participant_document_label']) }}" required maxlength="80" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="Apto médico / Deslinde">
        </label>

        <div class="grid gap-3 rounded-lg bg-slate-50 p-4 text-xs sm:col-span-2 sm:grid-cols-2">
            <div class="space-y-2">
                <p class="font-bold uppercase tracking-wide text-slate-500">Módulos y participación</p>
                <label class="flex items-center gap-2 font-medium text-slate-700">
                    <input type="hidden" name="show_publications" value="0">
                    <input type="checkbox" name="show_publications" value="1" @checked($settings['show_publications']) class="rounded border-slate-300 text-brand-700">
                    <span>Mostrar sección de novedades y publicaciones en portada</span>
                </label>
                <label class="flex items-center gap-2 font-medium text-slate-700">
                    <input type="hidden" name="allow_team_publications" value="0">
                    <input type="checkbox" name="allow_team_publications" value="1" @checked($settings['allow_team_publications']) class="rounded border-slate-300 text-brand-700">
                    <span>Permitir que los delegados publiquen novedades</span>
                </label>
                <label class="flex items-center gap-2 font-medium text-slate-700">
                    <input type="hidden" name="show_general_standings" value="0">
                    <input type="checkbox" name="show_general_standings" value="1" @checked($settings['show_general_standings']) class="rounded border-slate-300 text-brand-700">
                    <span>Mostrar tabla general acumulada entre disciplinas</span>
                </label>
            </div>
            <div class="space-y-2">
                <p class="font-bold uppercase tracking-wide text-slate-500">Privacidad y documentación</p>
                <label class="flex items-center gap-2 font-medium text-slate-700">
                    <input type="hidden" name="require_auth_for_images" value="0">
                    <input type="checkbox" name="require_auth_for_images" value="1" @checked($settings['require_auth_for_images']) class="rounded border-slate-300 text-brand-700">
                    <span>Exigir iniciar sesión para visualizar imágenes</span>
                </label>
                <label class="flex items-center gap-2 font-medium text-slate-700">
                    <input type="hidden" name="require_participant_document" value="0">
                    <input type="checkbox" name="require_participant_document" value="1" @checked($settings['require_participant_document']) class="rounded border-slate-300 text-brand-700">
                    <span>Exigir documentación adjunta aprobada en todas las disciplinas</span>
                </label>
                <label class="flex items-center gap-2 font-medium text-slate-700">
                    <input type="hidden" name="publication_videos_paused" value="0">
                    <input type="checkbox" name="publication_videos_paused" value="1" @checked($settings['publication_videos_paused']) class="rounded border-slate-300 text-brand-700">
                    <span>Pausar reproducción de videos en General</span>
                </label>
            </div>
        </div>

        <div class="sm:col-span-2">
            <button class="rounded-lg bg-brand-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-900">Guardar configuración general</button>
        </div>
    </form>
</section>
