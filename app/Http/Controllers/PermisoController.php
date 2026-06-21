<?php

namespace App\Http\Controllers;

use App\Models\Permiso;
use App\Models\Recurso;
use App\Models\Rol;
use App\Services\BitacoraService;
use App\Services\PermisoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PermisoController extends Controller
{
    /**
     * Matriz de acceso completa (roles × recursos × acciones) para el dashboard.
     */
    public function matriz(): JsonResponse
    {
        $roles = Rol::orderBy('id')->get(['id', 'nombre']);
        $recursos = Recurso::orderBy('id')->get(['id', 'clave', 'nombre']);
        $permisos = Permiso::all()->keyBy(fn ($p) => "{$p->rol_id}-{$p->recurso_id}");

        $celdas = [];
        foreach ($roles as $rol) {
            foreach ($recursos as $recurso) {
                $p = $permisos->get("{$rol->id}-{$recurso->id}");
                $celdas["{$rol->id}-{$recurso->id}"] = [
                    'ver' => (bool) ($p->ver ?? false),
                    'crear' => (bool) ($p->crear ?? false),
                    'editar' => (bool) ($p->editar ?? false),
                    'eliminar' => (bool) ($p->eliminar ?? false),
                ];
            }
        }

        return response()->json([
            'roles' => $roles,
            'recursos' => $recursos,
            'permisos' => $celdas,
        ]);
    }

    /**
     * Actualiza (upsert) una celda de la matriz: rol × recurso × acciones.
     */
    public function actualizar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'rol_id' => ['required', 'integer', Rule::exists('rol', 'id')],
            'recurso_id' => ['required', 'integer', Rule::exists('recurso', 'id')],
            'ver' => ['boolean'],
            'crear' => ['boolean'],
            'editar' => ['boolean'],
            'eliminar' => ['boolean'],
        ]);

        $permiso = Permiso::updateOrCreate(
            ['rol_id' => $datos['rol_id'], 'recurso_id' => $datos['recurso_id']],
            [
                'ver' => $datos['ver'] ?? false,
                'crear' => $datos['crear'] ?? false,
                'editar' => $datos['editar'] ?? false,
                'eliminar' => $datos['eliminar'] ?? false,
            ],
        );

        // Invalida la cache de permisos del rol afectado.
        PermisoService::olvidar((int) $datos['rol_id']);

        BitacoraService::registrar('accion', Auth::guard('api')->id(), 'permisos',
            "Actualizó permisos rol {$datos['rol_id']} / recurso {$datos['recurso_id']}");

        return response()->json($permiso);
    }
}
