<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\Rol;
use App\Services\BitacoraService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DeliveryController extends Controller
{
    /**
     * Listado de envíos. El Repartidor ve los disponibles (listos sin asignar)
     * y los suyos; Propietario/Vendedor ven todos.
     */
    public function index(Request $request): JsonResponse
    {
        $actor = Auth::guard('api')->user();

        $envios = Delivery::query()
            ->with(['pedido:id,estado,total,cliente_id', 'pedido.cliente:id,nombre,apellido', 'repartidor:id,nombre,apellido'])
            ->when($actor->rol_id === Rol::REPARTIDOR, function ($q) use ($actor) {
                // Disponibles para tomar (pedido listo, sin repartidor) o ya asignados a mí.
                $q->where(function ($w) use ($actor) {
                    $w->where('repartidor_id', $actor->id)
                        ->orWhere(fn ($d) => $d->whereNull('repartidor_id')
                            ->where('estado', 'pendiente')
                            ->whereHas('pedido', fn ($p) => $p->where('estado', 'listo')));
                });
            })
            ->when($request->query('estado'), fn ($q, $e) => $q->where('estado', $e))
            ->latest('id')
            ->get()
            ->map(fn ($d) => $this->serializar($d));

        return response()->json($envios);
    }

    /** El repartidor toma un envío disponible → asignado. */
    public function tomar(Delivery $delivery): JsonResponse
    {
        $actor = Auth::guard('api')->user();

        if ($delivery->repartidor_id) {
            return response()->json(['message' => 'El envío ya fue asignado.'], 422);
        }
        if ($delivery->pedido->estado !== 'listo') {
            return response()->json(['message' => 'El pedido aún no está listo en cocina.'], 422);
        }

        $delivery->update([
            'repartidor_id' => $actor->id,
            'estado' => 'asignado',
            'asignado_en' => now(),
        ]);

        BitacoraService::registrar('accion', $actor->id, 'delivery', "Tomó el envío #{$delivery->id}");

        return response()->json($this->serializar($delivery->fresh('pedido', 'repartidor')));
    }

    /** asignado → en_camino */
    public function enCamino(Delivery $delivery): JsonResponse
    {
        if ($error = $this->soloAsignadoAMi($delivery)) {
            return $error;
        }
        if ($delivery->estado !== 'asignado') {
            return response()->json(['message' => 'El envío no está asignado.'], 422);
        }

        $delivery->update(['estado' => 'en_camino']);
        BitacoraService::registrar('accion', Auth::guard('api')->id(), 'delivery', "Envío #{$delivery->id} en camino");

        return response()->json($this->serializar($delivery->fresh('pedido', 'repartidor')));
    }

    /** en_camino → entregado (cierra el pedido). */
    public function entregado(Delivery $delivery): JsonResponse
    {
        if ($error = $this->soloAsignadoAMi($delivery)) {
            return $error;
        }
        if ($delivery->estado !== 'en_camino') {
            return response()->json(['message' => 'El envío no está en camino.'], 422);
        }

        DB::transaction(function () use ($delivery) {
            $delivery->update(['estado' => 'entregado', 'entregado_en' => now()]);
            $delivery->pedido->update(['estado' => 'entregado']);
        });

        BitacoraService::registrar('accion', Auth::guard('api')->id(), 'delivery', "Entregó el envío #{$delivery->id}");

        return response()->json($this->serializar($delivery->fresh('pedido', 'repartidor')));
    }

    /** Marca un intento de entrega fallido. */
    public function fallido(Request $request, Delivery $delivery): JsonResponse
    {
        if ($error = $this->soloAsignadoAMi($delivery)) {
            return $error;
        }

        $datos = $request->validate(
            ['motivo' => ['required', 'string', 'max:200']],
            ['motivo.required' => 'Indique el motivo de la entrega fallida.'],
        );

        $delivery->update(['estado' => 'fallido', 'motivo_fallo' => $datos['motivo']]);
        BitacoraService::registrar('accion', Auth::guard('api')->id(), 'delivery', "Envío #{$delivery->id} fallido: {$datos['motivo']}");

        return response()->json($this->serializar($delivery->fresh('pedido', 'repartidor')));
    }

    private function soloAsignadoAMi(Delivery $delivery): ?JsonResponse
    {
        $actor = Auth::guard('api')->user();
        if ($actor->rol_id === Rol::REPARTIDOR && $delivery->repartidor_id !== $actor->id) {
            return response()->json(['message' => 'Solo podés actualizar tus envíos asignados.'], 403);
        }

        return null;
    }

    private function serializar(Delivery $d): array
    {
        return [
            'id' => $d->id,
            'pedido_id' => $d->pedido_id,
            'estado' => $d->estado,
            'direccion' => $d->direccion,
            'referencia' => $d->referencia,
            'telefono_contacto' => $d->telefono_contacto,
            'nombre_receptor' => $d->nombre_receptor,
            'costo_envio' => (float) $d->costo_envio,
            'motivo_fallo' => $d->motivo_fallo,
            'pedido_estado' => $d->pedido?->estado,
            'cliente' => $d->pedido?->cliente
                ? trim("{$d->pedido->cliente->nombre} {$d->pedido->cliente->apellido}")
                : null,
            'repartidor' => $d->repartidor
                ? trim("{$d->repartidor->nombre} {$d->repartidor->apellido}")
                : null,
        ];
    }
}
