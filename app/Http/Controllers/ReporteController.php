<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ReporteController extends Controller
{
    /**
     * Panel gerencial: agregaciones de negocio + estadísticas de acceso (CU8).
     */
    public function resumen(): JsonResponse
    {
        return response()->json($this->datos());
    }

    /**
     * Exporta el resumen a PDF con dompdf.
     */
    public function pdf(): Response
    {
        // El PDF se arma en el servidor (UTC): la hora visible va en hora de Bolivia.
        $pdf = Pdf::loadView('reportes.resumen', [
            'datos' => $this->datos(),
            'generado' => now('America/La_Paz')->format('d/m/Y H:i'),
        ])->setPaper('a4');

        return $pdf->download('reporte-tucafe-'.now('America/La_Paz')->format('Ymd_His').'.pdf');
    }

    private function datos(): array
    {
        return [
            'ventas_por_dia' => $this->ventasPorDia(),
            'productos_top' => $this->productosMasVendidos(),
            'cuentas_por_cobrar' => $this->cuentasPorCobrar(),
            'uso_mesas' => $this->usoMesas(),
            'delivery' => $this->estadisticasDelivery(),
            'acceso' => $this->estadisticasAcceso(),
        ];
    }

    /** Ventas de los últimos 7 días (monto y cantidad). */
    private function ventasPorDia(): array
    {
        return DB::table('venta')
            ->selectRaw('DATE(created_at) as dia, COUNT(*) as cantidad, SUM(total) as monto')
            ->where('created_at', '>=', now()->subDays(7)->startOfDay())
            ->groupByRaw('DATE(created_at)')
            ->orderByRaw('DATE(created_at)')
            ->get()
            ->map(fn ($r) => [
                'dia' => $r->dia,
                'cantidad' => (int) $r->cantidad,
                'monto' => (float) $r->monto,
            ])->all();
    }

    /** Productos más vendidos (por cantidad). */
    private function productosMasVendidos(): array
    {
        return DB::table('detalle_pedido as dp')
            ->join('producto as p', 'p.id', '=', 'dp.producto_id')
            ->selectRaw('p.nombre, SUM(dp.cantidad) as unidades, SUM(dp.subtotal) as ingreso')
            ->groupBy('p.nombre')
            ->orderByDesc('unidades')
            ->limit(10)
            ->get()
            ->map(fn ($r) => [
                'nombre' => $r->nombre,
                'unidades' => (int) $r->unidades,
                'ingreso' => (float) $r->ingreso,
            ])->all();
    }

    /** Cuentas por cobrar: ventas pendientes de pago. */
    private function cuentasPorCobrar(): array
    {
        $row = DB::table('venta')
            ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(total), 0) as monto')
            ->where('estado_pago', 'pendiente')
            ->first();

        return ['cantidad' => (int) $row->cantidad, 'monto' => (float) $row->monto];
    }

    /** Estado actual de las mesas. */
    private function usoMesas(): array
    {
        return DB::table('mesa')
            ->selectRaw('estado, COUNT(*) as cantidad')
            ->groupBy('estado')
            ->pluck('cantidad', 'estado')
            ->all();
    }

    /** Estadísticas de delivery: envíos por estado y costo total. */
    private function estadisticasDelivery(): array
    {
        $porEstado = DB::table('delivery')
            ->selectRaw('estado, COUNT(*) as cantidad')
            ->groupBy('estado')
            ->pluck('cantidad', 'estado')
            ->all();

        $entregados = DB::table('delivery')->where('estado', 'entregado')->count();

        return [
            'por_estado' => $porEstado,
            'entregados' => $entregados,
        ];
    }

    /** Estadísticas de acceso desde la bitácora (requisito web 8). */
    private function estadisticasAcceso(): array
    {
        $logins = DB::table('bitacora')
            ->selectRaw("accion, COUNT(*) as cantidad")
            ->whereIn('accion', ['login_ok', 'login_fallido', 'logout'])
            ->groupBy('accion')
            ->pluck('cantidad', 'accion')
            ->all();

        $recursos = DB::table('bitacora')
            ->selectRaw('recurso, COUNT(*) as cantidad')
            ->where('accion', 'acceso_recurso')
            ->whereNotNull('recurso')
            ->groupBy('recurso')
            ->orderByDesc('cantidad')
            ->limit(10)
            ->get()
            ->map(fn ($r) => ['recurso' => $r->recurso, 'cantidad' => (int) $r->cantidad])
            ->all();

        return ['logins' => $logins, 'recursos_mas_accedidos' => $recursos];
    }
}
