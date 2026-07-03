<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class BitacoraController extends Controller
{
    /** Listado de auditoría paginado, con filtros por acción, usuario y rango de fechas. */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['desde' => ['nullable', 'date'], 'hasta' => ['nullable', 'date']]);

        // Los filtros de fecha llegan como día local (Bolivia) y la BD guarda UTC.
        $registros = Bitacora::query()
            ->with('usuario:id,nombre,apellido,correo')
            ->when($request->query('accion'), fn ($q, $a) => $q->where('accion', $a))
            ->when($request->query('usuario_id'), fn ($q, $u) => $q->where('usuario_id', $u))
            ->when($request->query('desde'), fn ($q, $d) => $q->where('fecha', '>=', Carbon::parse($d, 'America/La_Paz')->startOfDay()->utc()))
            ->when($request->query('hasta'), fn ($q, $d) => $q->where('fecha', '<=', Carbon::parse($d, 'America/La_Paz')->endOfDay()->utc()))
            ->latest('id')
            ->paginate(20);

        return response()->json([
            'data' => collect($registros->items())->map(fn ($b) => [
                'id' => $b->id,
                'accion' => $b->accion,
                'recurso' => $b->recurso,
                'descripcion' => $b->descripcion,
                'usuario' => $b->usuario ? trim("{$b->usuario->nombre} {$b->usuario->apellido}") : 'Sistema/anónimo',
                'ip' => $b->ip,
                'fecha' => $b->fecha?->toDateTimeString(),
            ])->values(),
            'pagina' => $registros->currentPage(),
            'paginas' => $registros->lastPage(),
            'total' => $registros->total(),
        ]);
    }
}
