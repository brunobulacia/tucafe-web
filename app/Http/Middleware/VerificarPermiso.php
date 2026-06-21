<?php

namespace App\Http\Middleware;

use App\Services\BitacoraService;
use App\Services\PermisoService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerificarPermiso
{
    /**
     * Control fino por matriz de acceso (recurso × acción).
     * Uso en rutas:  ->middleware('permiso:catalogo,crear')
     */
    public function handle(Request $request, Closure $next, string $recurso, string $accion = 'ver'): Response
    {
        $usuario = Auth::guard('api')->user();

        if (! $usuario) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        if (! PermisoService::permite((int) $usuario->rol_id, $recurso, $accion)) {
            BitacoraService::registrar(
                'acceso_recurso',
                $usuario->id,
                $recurso,
                "Permiso denegado: {$accion} sobre {$recurso}",
            );

            return response()->json([
                'message' => "No tienes permiso para {$accion} en {$recurso}.",
            ], 403);
        }

        return $next($request);
    }
}
