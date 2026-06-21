<?php

namespace App\Services;

use App\Models\Permiso;
use Illuminate\Support\Facades\Cache;

class PermisoService
{
    /**
     * ¿El rol tiene la acción indicada sobre el recurso (clave)?
     *
     * @param  string  $accion  ver|crear|editar|eliminar
     */
    public static function permite(int $rolId, string $recursoClave, string $accion = 'ver'): bool
    {
        $matriz = self::matrizDeRol($rolId);

        return (bool) ($matriz[$recursoClave][$accion] ?? false);
    }

    /**
     * Matriz del rol en forma: ['catalogo' => ['ver'=>true, ...], ...].
     * Cacheada 5 min para no consultar en cada request.
     */
    public static function matrizDeRol(int $rolId): array
    {
        return Cache::remember("permisos_rol_{$rolId}", 300, function () use ($rolId) {
            $permisos = Permiso::with('recurso')->where('rol_id', $rolId)->get();

            $matriz = [];
            foreach ($permisos as $p) {
                if (! $p->recurso) {
                    continue;
                }
                $matriz[$p->recurso->clave] = [
                    'ver' => $p->ver,
                    'crear' => $p->crear,
                    'editar' => $p->editar,
                    'eliminar' => $p->eliminar,
                ];
            }

            return $matriz;
        });
    }

    public static function olvidar(int $rolId): void
    {
        Cache::forget("permisos_rol_{$rolId}");
    }
}
