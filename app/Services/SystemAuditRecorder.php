<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class SystemAuditRecorder
{
    /** @var array<string, string> */
    private const ACTION_LABELS = [
        'publications.store' => 'Creó una publicación',
        'publications.destroy' => 'Eliminó una publicación',
        'rosters.enroll' => 'Inscribió un participante',
        'participants.update' => 'Actualizó un participante',
        'rosters.remove' => 'Retiró un participante de una disciplina',
        'rosters.validate' => 'Validó un plantel',
        'participants.review' => 'Revisó documentación de un participante',
        'matches.generate' => 'Generó fixture automático',
        'matches.store' => 'Creó un encuentro',
        'matches.update' => 'Actualizó un encuentro o resultado',
        'matches.destroy' => 'Eliminó un encuentro',
        'timed-records.save' => 'Registró tiempo de prueba cronometrada',
        'admin.settings.update' => 'Actualizó configuración general',
        'admin.appearance.update' => 'Actualizó la apariencia y estilo del torneo',
        'admin.teams.store' => 'Creó un equipo',
        'admin.teams.update' => 'Editó un equipo',
        'admin.teams.destroy' => 'Eliminó un equipo',
        'admin.teams.toggle-lock' => 'Cambió estado de cierre de equipo',
        'admin.disciplines.store' => 'Creó una disciplina',
        'admin.disciplines.update' => 'Editó una disciplina',
        'admin.disciplines.destroy' => 'Eliminó una disciplina',
        'admin.disciplines.toggle-status' => 'Cambió estado de cierre de disciplina',
        'admin.disciplines.toggle-roster-lock' => 'Cambió bloqueo de planteles de disciplina',
        'admin.users.store' => 'Creó un usuario',
        'admin.users.update' => 'Actualizó un usuario',
        'admin.users.destroy' => 'Eliminó un usuario',
        'admin.users.impersonate' => 'Inició sesión como otro usuario',
        'impersonation.destroy' => 'Volvió a su cuenta de administrador',
    ];

    public function recordFromRequest(Request $request, User $actor): void
    {
        try {
            if (! Schema::hasTable('audit_logs')) {
                return;
            }
        } catch (\Throwable) {
            return;
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        if ($routeName === '' || in_array($routeName, ['login.store', 'logout'], true)) {
            return;
        }

        $label = self::ACTION_LABELS[$routeName] ?? 'Ejecutó una acción administrativa';
        $targets = [];

        foreach ($request->route()?->parameters() ?? [] as $key => $value) {
            if (is_object($value) && method_exists($value, 'getKey')) {
                $targets[] = ucfirst((string) $key).' #'.$value->getKey();
            } elseif (is_scalar($value)) {
                $targets[] = ucfirst((string) $key).': '.$value;
            }
        }

        AuditLog::create([
            'actor_id' => $actor->id,
            'actor_label' => $actor->accountLabel(),
            'actor_role' => $actor->role,
            'action' => $routeName,
            'action_label' => $label,
            'method' => $request->method(),
            'path' => '/'.ltrim($request->path(), '/'),
            'summary' => $label.($targets !== [] ? ' ('.implode(', ', $targets).')' : ''),
            'targets' => $targets,
            'created_at' => now(),
        ]);
    }
}
