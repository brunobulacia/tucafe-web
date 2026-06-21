<?php

namespace App\Http\Middleware;

use App\Services\BitacoraService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Primera barrera de control de acceso por rol (rol_id del token JWT).
     * Uso en rutas:  ->middleware('checkRole:1')  o  'checkRole:1,2'
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = Auth::guard('api')->user();

        if (! $usuario) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $rolesPermitidos = array_map('intval', $roles);

        if (! in_array((int) $usuario->rol_id, $rolesPermitidos, true)) {
            BitacoraService::registrar(
                'acceso_recurso',
                $usuario->id,
                $request->path(),
                'Acceso denegado por rol',
            );

            return response()->json(['message' => 'No tienes permiso para esta acción.'], 403);
        }

        return $next($request);
    }
}
