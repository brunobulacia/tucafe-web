<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Services\BitacoraService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CocinaController extends Controller
{
    /**
     * Cola de cocina: pedidos pendientes y en preparación (los más viejos primero).
     */
    public function cola(): JsonResponse
    {
        $pedidos = Pedido::query()
            ->whereIn('estado', ['pendiente', 'en_preparacion'])
            ->with(['mesa:id,numero', 'detalles.producto:id,nombre', 'delivery:id,pedido_id,estado'])
            ->oldest('id')
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'estado' => $p->estado,
                'tipo_servicio' => $p->tipo_servicio,
                'mesa' => $p->mesa?->numero,
                'creado' => $p->created_at?->toDateTimeString(),
                'items' => $p->detalles->map(fn ($d) => [
                    'producto' => $d->producto?->nombre,
                    'cantidad' => $d->cantidad,
                    'observacion' => $d->observacion,
                ]),
            ]);

        return response()->json($pedidos);
    }

    /** pendiente → en_preparacion */
    public function iniciar(Pedido $pedido): JsonResponse
    {
        if ($pedido->estado !== 'pendiente') {
            return response()->json(['message' => 'El pedido no está pendiente.'], 422);
        }

        $pedido->update(['estado' => 'en_preparacion']);
        BitacoraService::registrar('accion', Auth::guard('api')->id(), 'cocina', "Inició preparación del pedido #{$pedido->id}");

        return response()->json(['message' => 'Preparación iniciada.', 'estado' => $pedido->estado]);
    }

    /**
     * en_preparacion → listo. Notifica al salón (local) o deja el envío
     * disponible para el repartidor (delivery: pendiente → asignado pendiente de toma).
     */
    public function marcarListo(Pedido $pedido): JsonResponse
    {
        if ($pedido->estado !== 'en_preparacion') {
            return response()->json(['message' => 'El pedido no está en preparación.'], 422);
        }

        DB::transaction(function () use ($pedido) {
            $pedido->update(['estado' => 'listo']);
            // En delivery, el envío queda disponible para asignación al repartidor.
            if ($pedido->tipo_servicio === 'delivery' && $pedido->delivery && $pedido->delivery->estado === 'pendiente') {
                // se mantiene 'pendiente' hasta que un repartidor lo tome (CU Delivery)
                $pedido->delivery->touch();
            }
        });

        BitacoraService::registrar('accion', Auth::guard('api')->id(), 'cocina', "Marcó listo el pedido #{$pedido->id}");

        return response()->json([
            'message' => $pedido->tipo_servicio === 'delivery'
                ? 'Pedido listo. Disponible para el repartidor.'
                : 'Pedido listo. Notificado al salón.',
            'estado' => $pedido->estado,
        ]);
    }
}
