<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Models\Venta;
use App\Services\BitacoraService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class VentaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['desde' => ['nullable', 'date'], 'hasta' => ['nullable', 'date']]);

        // Los filtros de fecha llegan como día local (Bolivia) y la BD guarda UTC.
        $filtrada = Venta::query()
            ->when($request->query('tipo'), fn ($q, $t) => $q->where('tipo', $t))
            ->when($request->query('estado_pago'), fn ($q, $e) => $q->where('estado_pago', $e))
            ->when($request->query('desde'), fn ($q, $d) => $q->where('created_at', '>=', Carbon::parse($d, 'America/La_Paz')->startOfDay()->utc()))
            ->when($request->query('hasta'), fn ($q, $d) => $q->where('created_at', '<=', Carbon::parse($d, 'America/La_Paz')->endOfDay()->utc()));

        // Totales sobre TODO el filtro (no solo la página visible).
        $totales = (clone $filtrada)
            ->selectRaw("COUNT(*) as cantidad, COALESCE(SUM(total), 0) as monto,
                COALESCE(SUM(CASE WHEN estado_pago = 'pendiente' THEN total ELSE 0 END), 0) as pendiente")
            ->first();

        $ventas = $filtrada
            ->with(['pedido:id,tipo_servicio,cliente_id', 'pedido.cliente:id,nombre,apellido'])
            ->latest('id')
            ->paginate(15);

        return response()->json([
            'data' => collect($ventas->items())->map(fn ($v) => $this->serializar($v))->values(),
            'pagina' => $ventas->currentPage(),
            'paginas' => $ventas->lastPage(),
            'total' => $ventas->total(),
            'totales' => [
                'cantidad' => (int) $totales->cantidad,
                'monto' => (float) $totales->monto,
                'pendiente' => (float) $totales->pendiente,
            ],
        ]);
    }

    /**
     * Cierra un pedido en una venta (contado o crédito).
     * total = subtotal de ítems + costo_envio (si delivery).
     */
    public function cerrar(Request $request, Pedido $pedido): JsonResponse
    {
        $datos = $request->validate(
            ['tipo' => ['required', Rule::in(['contado', 'credito'])]],
            ['tipo.required' => 'Debe indicar el tipo de venta (contado o crédito).'],
        );

        if ($pedido->estado === 'cancelado') {
            return response()->json(['message' => 'El pedido está cancelado.'], 422);
        }
        if ($pedido->venta()->exists()) {
            return response()->json(['message' => 'El pedido ya tiene una venta registrada.'], 422);
        }

        $venta = DB::transaction(function () use ($pedido, $datos) {
            $pedido->loadMissing('detalles', 'delivery', 'mesa');

            $subtotal = (float) $pedido->detalles->sum('subtotal');
            $costoEnvio = (float) ($pedido->delivery->costo_envio ?? 0);

            $venta = Venta::create([
                'pedido_id' => $pedido->id,
                'vendedor_id' => Auth::guard('api')->id(),
                'tipo' => $datos['tipo'],
                'subtotal' => $subtotal,
                'costo_envio' => $costoEnvio,
                'total' => $subtotal + $costoEnvio,
                'estado_pago' => 'pendiente',
            ]);

            // Cierre del pedido: local → entregado + libera mesa.
            if ($pedido->tipo_servicio === 'local') {
                $pedido->update(['estado' => 'entregado']);
                $pedido->mesa?->update(['estado' => 'libre']);
            }
            // Delivery: el estado del pedido lo cierra el repartidor al entregar.

            return $venta;
        });

        BitacoraService::registrar('accion', Auth::guard('api')->id(), 'ventas',
            "Cerró venta #{$venta->id} ({$venta->tipo}) por Bs {$venta->total}");

        return response()->json($this->serializar($venta->load('pedido.cliente')), 201);
    }

    /** Ventas del cliente autenticado (para su sección "Mis pagos"). */
    public function misVentas(): JsonResponse
    {
        $ventas = Venta::query()
            ->whereHas('pedido', fn ($q) => $q->where('cliente_id', Auth::guard('api')->id()))
            ->with(['pedido:id,tipo_servicio', 'planPago'])
            ->latest('id')
            ->get()
            ->map(fn ($v) => $this->serializar($v));

        return response()->json($ventas);
    }

    public function show(Venta $venta): JsonResponse
    {
        return response()->json($this->serializar(
            $venta->load(['pedido.cliente:id,nombre,apellido', 'pedido.detalles.producto:id,nombre', 'planPago.cuotas', 'pagos'])
        ));
    }

    private function serializar(Venta $v): array
    {
        return [
            'id' => $v->id,
            'pedido_id' => $v->pedido_id,
            'tipo' => $v->tipo,
            'tipo_servicio' => $v->pedido?->tipo_servicio,
            'cliente' => $v->pedido?->cliente
                ? trim("{$v->pedido->cliente->nombre} {$v->pedido->cliente->apellido}")
                : null,
            'subtotal' => (float) $v->subtotal,
            'costo_envio' => (float) $v->costo_envio,
            'total' => (float) $v->total,
            'estado_pago' => $v->estado_pago,
            'fecha' => $v->created_at?->toDateTimeString(),
            'plan_pago' => $v->relationLoaded('planPago') && $v->planPago ? [
                'numero_cuotas' => $v->planPago->numero_cuotas,
                'saldo' => (float) $v->planPago->saldo,
                'estado' => $v->planPago->estado,
            ] : null,
        ];
    }
}
