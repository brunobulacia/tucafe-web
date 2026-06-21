<?php

namespace App\Http\Middleware;

use App\Services\BitacoraService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RegistrarBitacora
{
    /**
     * Registra el acceso a un recurso protegido (para "recursos más accedidos").
     * Uso:  ->middleware('bitacora:catalogo')
     * Solo audita peticiones exitosas de lectura/escritura ya autorizadas.
     */
    public function handle(Request $request, Closure $next, ?string $recurso = null): Response
    {
        $response = $next($request);

        $usuario = Auth::guard('api')->user();
        $status = $response->getStatusCode();

        if ($usuario && $status < 400) {
            BitacoraService::registrar(
                'acceso_recurso',
                $usuario->id,
                $recurso ?? $request->path(),
                strtoupper($request->method()).' '.$request->path(),
                $request,
            );
        }

        return $response;
    }
}
