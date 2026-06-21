<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BitacoraController extends Controller
{
    /** Listado de auditoría con filtros por acción y usuario. */
    public function index(Request $request): JsonResponse
    {
        $registros = Bitacora::query()
            ->with('usuario:id,nombre,apellido,correo')
            ->when($request->query('accion'), fn ($q, $a) => $q->where('accion', $a))
            ->when($request->query('usuario_id'), fn ($q, $u) => $q->where('usuario_id', $u))
            ->latest('id')
            ->limit(300)
            ->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'accion' => $b->accion,
                'recurso' => $b->recurso,
                'descripcion' => $b->descripcion,
                'usuario' => $b->usuario ? trim("{$b->usuario->nombre} {$b->usuario->apellido}") : 'Sistema/anónimo',
                'ip' => $b->ip,
                'fecha' => $b->fecha?->toDateTimeString(),
            ]);

        return response()->json($registros);
    }
}
