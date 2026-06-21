<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ContadorVisitas
{
    /**
     * Incrementa (upsert) el contador de visitas de una página.
     * Uso:  ->middleware('visitas:landing')
     */
    public function handle(Request $request, Closure $next, string $pagina): Response
    {
        DB::table('visitas')->upsert(
            [['pagina' => $pagina, 'contador' => 1, 'actualizado_en' => now()]],
            ['pagina'],
            // En conflicto: incrementa el contador existente.
            ['contador' => DB::raw('visitas.contador + 1'), 'actualizado_en' => DB::raw('now()')],
        );

        return $next($request);
    }
}
