<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class VisitaController extends Controller
{
    /**
     * Registra una visita a la página y devuelve el contador actualizado.
     * Público (requisito web 7). Endpoint: POST /api/visitas/{pagina}
     */
    public function incrementar(string $pagina): JsonResponse
    {
        $pagina = substr(preg_replace('/[^a-z0-9_\-\/]/i', '', $pagina), 0, 120) ?: 'desconocida';

        DB::table('visitas')->upsert(
            [['pagina' => $pagina, 'contador' => 1, 'actualizado_en' => now()]],
            ['pagina'],
            ['contador' => DB::raw('visitas.contador + 1'), 'actualizado_en' => DB::raw('now()')],
        );

        $contador = (int) DB::table('visitas')->where('pagina', $pagina)->value('contador');

        return response()->json(['pagina' => $pagina, 'contador' => $contador]);
    }

    /**
     * Consulta el contador sin incrementarlo.
     */
    public function mostrar(string $pagina): JsonResponse
    {
        $contador = (int) DB::table('visitas')->where('pagina', $pagina)->value('contador');

        return response()->json(['pagina' => $pagina, 'contador' => $contador]);
    }
}
