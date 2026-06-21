<?php

namespace App\Services;

use App\Models\Bitacora;
use Illuminate\Http\Request;

class BitacoraService
{
    /**
     * Registra un evento en la bitácora de auditoría.
     *
     * @param  string  $accion  login_ok|login_fallido|logout|acceso_recurso|accion
     */
    public static function registrar(
        string $accion,
        ?int $usuarioId = null,
        ?string $recurso = null,
        ?string $descripcion = null,
        ?Request $request = null,
    ): Bitacora {
        $request ??= request();

        return Bitacora::create([
            'usuario_id' => $usuarioId,
            'accion' => $accion,
            'recurso' => $recurso,
            'descripcion' => $descripcion,
            'ip' => $request?->ip(),
            'user_agent' => substr((string) $request?->userAgent(), 0, 255),
            'fecha' => now(),
        ]);
    }
}
