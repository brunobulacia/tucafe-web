<?php

namespace App\Http\Controllers;

use App\Http\Requests\PedidoRequest;
use App\Models\Mesa;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Rol;
use App\Services\BitacoraService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PedidoController extends Controller
{
    /**
     * Listado de pedidos. El Cliente solo ve los suyos; el resto, todos
     * (con filtros por estado / tipo_servicio).
     */
    public function index(Request $request): JsonResponse
    {
        $actor = Auth::guard('api')->user();

        $request->validate(['desde' => ['nullable', 'date'], 'hasta' => ['nullable', 'date']]);

        // Los filtros de fecha llegan como día local (Bolivia) y la BD guarda UTC.
        $pedidos = Pedido::query()
            ->with(['cliente:id,nombre,apellido', 'mesa:id,numero', 'delivery.repartidor:id,nombre,apellido', 'detalles.producto:id,nombre', 'venta:id,pedido_id,estado_pago'])
            ->when($actor->rol_id === Rol::CLIENTE, fn ($q) => $q->where('cliente_id', $actor->id))
            ->when($request->query('estado'), fn ($q, $e) => $q->where('estado', $e))
            ->when($request->query('tipo_servicio'), fn ($q, $t) => $q->where('tipo_servicio', $t))
            ->when($request->query('desde'), fn ($q, $d) => $q->where('created_at', '>=', Carbon::parse($d, 'America/La_Paz')->startOfDay()->utc()))
            ->when($request->query('hasta'), fn ($q, $d) => $q->where('created_at', '<=', Carbon::parse($d, 'America/La_Paz')->endOfDay()->utc()))
            ->latest('id')
            ->paginate(12);

        return response()->json([
            'data' => collect($pedidos->items())->map(fn ($p) => $this->serializar($p))->values(),
            'pagina' => $pedidos->currentPage(),
            'paginas' => $pedidos->lastPage(),
            'total' => $pedidos->total(),
        ]);
    }

    public function show(Pedido $pedido): JsonResponse
    {
        $actor = Auth::guard('api')->user();
        if ($actor->rol_id === Rol::CLIENTE && $pedido->cliente_id !== $actor->id) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        return response()->json($this->serializar(
            $pedido->load(['cliente:id,nombre,apellido', 'mesa:id,numero', 'delivery', 'detalles.producto:id,nombre'])
        ));
    }

    /**
     * Crea un pedido (local o delivery) con su detalle, en una transacción.
     */
    public function store(PedidoRequest $request): JsonResponse
    {
        $actor = Auth::guard('api')->user();
        $datos = $request->validated();

        // El Cliente solo crea pedidos para sí mismo.
        $clienteId = $actor->rol_id === Rol::CLIENTE
            ? $actor->id
            : ($datos['cliente_id'] ?? $actor->id);

        $vendedorId = $actor->rol_id === Rol::VENDEDOR ? $actor->id : null;
        $esDelivery = $datos['tipo_servicio'] === 'delivery';

        // Validación de mesa (local).
        $mesa = null;
        if (! $esDelivery) {
            $mesa = Mesa::findOrFail($datos['mesa_id']);
            if ($mesa->estado === 'ocupada') {
                return response()->json(['message' => "La mesa {$mesa->numero} ya está ocupada."], 422);
            }
        }

        // Cargar productos y verificar disponibilidad.
        $ids = collect($datos['items'])->pluck('producto_id')->unique();
        $productos = Producto::whereIn('id', $ids)->get()->keyBy('id');

        foreach ($datos['items'] as $item) {
            $prod = $productos->get($item['producto_id']);
            if (! $prod || ! $prod->disponible) {
                $nombre = $prod->nombre ?? "#{$item['producto_id']}";
                return response()->json(['message' => "El producto «{$nombre}» no está disponible."], 422);
            }
        }

        $pedido = DB::transaction(function () use ($datos, $clienteId, $vendedorId, $esDelivery, $mesa, $productos) {
            $subtotal = 0;
            // Tarifa del negocio (config/tucafe.php): se ignora cualquier monto del cliente.
            $costoEnvio = $esDelivery ? (float) config('tucafe.costo_envio') : 0;

            $pedido = Pedido::create([
                'cliente_id' => $clienteId,
                'vendedor_id' => $vendedorId,
                'mesa_id' => $esDelivery ? null : $mesa->id,
                'tipo_servicio' => $datos['tipo_servicio'],
                'estado' => 'pendiente',
                'total' => 0,
                'observacion' => $datos['observacion'] ?? null,
            ]);

            foreach ($datos['items'] as $item) {
                $prod = $productos->get($item['producto_id']);
                $cantidad = (int) $item['cantidad'];
                $linea = (float) $prod->precio * $cantidad;
                $subtotal += $linea;

                $pedido->detalles()->create([
                    'producto_id' => $prod->id,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $prod->precio,
                    'subtotal' => $linea,
                    'observacion' => $item['observacion'] ?? null,
                ]);
            }

            $pedido->update(['total' => $subtotal + $costoEnvio]);

            if ($esDelivery) {
                $pedido->delivery()->create([
                    'direccion' => $datos['delivery']['direccion'],
                    'referencia' => $datos['delivery']['referencia'] ?? null,
                    'latitud' => $datos['delivery']['latitud'] ?? null,
                    'longitud' => $datos['delivery']['longitud'] ?? null,
                    'telefono_contacto' => $datos['delivery']['telefono_contacto'],
                    'nombre_receptor' => $datos['delivery']['nombre_receptor'] ?? null,
                    'costo_envio' => $costoEnvio,
                    'estado' => 'pendiente',
                ]);
            } else {
                // Local: la mesa pasa a ocupada (notificación a cocina vía estado pendiente).
                $mesa->update(['estado' => 'ocupada']);
            }

            return $pedido;
        });

        BitacoraService::registrar('accion', $actor->id, 'pedidos', "Creó pedido #{$pedido->id} ({$pedido->tipo_servicio})");

        return response()->json(
            $this->serializar($pedido->load(['mesa:id,numero', 'delivery', 'detalles.producto:id,nombre'])),
            201,
        );
    }

    /**
     * Cancela un pedido aún no entregado y libera la mesa si era local.
     */
    public function cancelar(Pedido $pedido): JsonResponse
    {
        $actor = Auth::guard('api')->user();

        if ($actor->rol_id === Rol::CLIENTE && $pedido->cliente_id !== $actor->id) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }
        if (in_array($pedido->estado, ['entregado', 'cancelado'], true)) {
            return response()->json(['message' => 'El pedido ya está cerrado.'], 422);
        }

        DB::transaction(function () use ($pedido) {
            $pedido->update(['estado' => 'cancelado']);
            if ($pedido->mesa_id) {
                $pedido->mesa?->update(['estado' => 'libre']);
            }
            if ($pedido->delivery) {
                $pedido->delivery->update(['estado' => 'cancelado']);
            }
        });

        BitacoraService::registrar('accion', $actor->id, 'pedidos', "Canceló pedido #{$pedido->id}");

        return response()->json(['message' => 'Pedido cancelado.']);
    }

    private function serializar(Pedido $p): array
    {
        return [
            'id' => $p->id,
            'cliente' => $p->cliente ? trim("{$p->cliente->nombre} {$p->cliente->apellido}") : null,
            'cliente_id' => $p->cliente_id,
            'tipo_servicio' => $p->tipo_servicio,
            'estado' => $p->estado,
            'total' => (float) $p->total,
            'observacion' => $p->observacion,
            'mesa' => $p->mesa?->numero,
            'creado' => $p->created_at?->toDateTimeString(),
            'venta' => $p->relationLoaded('venta') && $p->venta ? [
                'id' => $p->venta->id,
                'estado_pago' => $p->venta->estado_pago,
            ] : null,
            'delivery' => $p->delivery ? [
                'estado' => $p->delivery->estado,
                'direccion' => $p->delivery->direccion,
                'costo_envio' => (float) $p->delivery->costo_envio,
                'repartidor' => $p->delivery->repartidor
                    ? trim("{$p->delivery->repartidor->nombre} {$p->delivery->repartidor->apellido}")
                    : null,
                'asignado_en' => $p->delivery->asignado_en?->toDateTimeString(),
                'entregado_en' => $p->delivery->entregado_en?->toDateTimeString(),
            ] : null,
            'detalles' => $p->detalles->map(fn ($d) => [
                'producto' => $d->producto?->nombre,
                'cantidad' => $d->cantidad,
                'precio_unitario' => (float) $d->precio_unitario,
                'subtotal' => (float) $d->subtotal,
                'observacion' => $d->observacion,
            ]),
        ];
    }
}
