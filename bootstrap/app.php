<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\RecordSystemAudit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [RecordSystemAudit::class]);
        $middleware->alias([
            'role' => EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['shareable_password']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            $messages = [
                401 => ['Necesitás iniciar sesión', 'Ingresá con tu cuenta para continuar.'],
                403 => ['No tenés permiso para acceder', 'Tu cuenta no tiene acceso a esta sección o acción.'],
                404 => ['No encontramos esta página', 'Revisá el enlace o volvé al inicio del torneo.'],
                405 => ['No pudimos completar la acción', 'Volvé a la página e intentá nuevamente.'],
                408 => ['La solicitud tardó demasiado', 'Revisá tu conexión e intentá nuevamente.'],
                413 => ['El archivo es demasiado grande', 'Elegí un archivo más pequeño e intentá nuevamente.'],
                414 => ['No pudimos abrir este enlace', 'Volvé al inicio del torneo para continuar.'],
                419 => ['La sesión venció', 'Actualizá la página e iniciá sesión nuevamente si es necesario.'],
                422 => ['Revisá los datos ingresados', 'Corregí los datos e intentá nuevamente.'],
                429 => ['Realizaste muchos intentos seguidos', 'Esperá unos minutos antes de volver a intentar.'],
                500 => ['No pudimos completar la acción', 'Intentá nuevamente más tarde. Si el problema continúa, avisá a la organización.'],
                503 => ['El torneo no está disponible por el momento', 'Estamos realizando tareas de mantenimiento. Volvé a intentar más tarde.'],
            ];
            $status = $response->getStatusCode();
            if ($status < 400 || $exception instanceof ValidationException) {
                return $response;
            }

            [$title, $message] = $messages[$status] ?? ['No pudimos completar la acción', 'Intentá nuevamente más tarde. Si el problema continúa, avisá a la organización.'];
            if ($request->is('api/*') || $request->expectsJson()) {
                $response->setContent(json_encode(['message' => $message], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
                $response->headers->set('Content-Type', 'application/json');
            } else {
                $response->setContent(view('errors.friendly', compact('title', 'message'))->render());
                $response->headers->set('Content-Type', 'text/html; charset=UTF-8');
            }
            $response->headers->remove('Content-Length');

            return $response;
        });
    })->create();
