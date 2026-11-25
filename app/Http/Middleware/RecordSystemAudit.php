<?php

namespace App\Http\Middleware;

use App\Services\SystemAuditRecorder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordSystemAudit
{
    public function __construct(private readonly SystemAuditRecorder $recorder) {}

    public function handle(Request $request, Closure $next): Response
    {
        $actor = $request->user();
        $response = $next($request);

        if ($actor && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $status = $response->getStatusCode();
            if ($status >= 200 && $status < 400 && ! $request->session()->has('errors')) {
                $this->recorder->recordFromRequest($request, $actor);
            }
        }

        return $response;
    }
}
