<?php

namespace App\Http\Controllers;

use App\Models\Cuota;
use App\Models\MetodoPago;
use App\Models\Pago;
use App\Models\PlanPago;
use App\Models\Venta;
use App\Services\BitacoraService;
use App\Models\Rol;
use App\Services\PagoFacilService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class PagoController extends Controller
{
    public function __construct(private readonly PagoFacilService $pagoFacil)
    {
    }

    /* =================== Métodos de pago por usuario =================== */

    public function metodos(): JsonResponse
    {
        $metodos = MetodoPago::where('usuario_id', Auth::guard('api')->id())
            ->where('activo', true)
            ->get(['id', 'tipo', 'etiqueta', 'ultimos4', 'activo']);

        return response()->json($metodos);
    }

    public function guardarMetodo(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'tipo' => ['required', Rule::in(['efectivo', 'qr'])],
            'etiqueta' => ['nullable', 'string', 'max:60'],
            'ultimos4' => ['nullable', 'string', 'size:4'],
            'token_externo' => ['nullable', 'string', 'max:120'],
        ], [
            'tipo.required' => 'El tipo de método es obligatorio.',
            'tipo.in' => 'El método debe ser efectivo o QR.',
            'ultimos4.size' => 'Solo se guardan los últimos 4 dígitos.',
        ]);

        $datos['usuario_id'] = Auth::guard('api')->id();
        $datos['activo'] = true;
        $metodo = MetodoPago::create($datos);

        return response()->json($metodo->only(['id', 'tipo', 'etiqueta', 'ultimos4', 'activo']), 201);
    }

    public function eliminarMetodo(MetodoPago $metodo): JsonResponse
    {
        if ($metodo->usuario_id !== Auth::guard('api')->id()) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }
        $metodo->update(['activo' => false]);

        return response()->json(['message' => 'Método eliminado.']);
    }

    /* =================== Cobro de una venta al contado =================== */

    public function generarCobroVenta(Request $request, Venta $venta): JsonResponse
    {
        if ($denegado = $this->verificarDueño($venta)) {
            return $denegado;
        }
        if ($venta->estado_pago === 'pagado') {
            return response()->json(['message' => 'La venta ya está pagada.'], 422);
        }

        $pendiente = $this->saldoVenta($venta);
        if ($pendiente <= 0) {
            return response()->json(['message' => 'No hay saldo pendiente.'], 422);
        }

        // 1) Se crea el pago pendiente para obtener su id.
        $pago = Pago::create([
            'venta_id' => $venta->id,
            'metodo_pago_id' => $request->input('metodo_pago_id'),
            'monto' => $pendiente,
            'estado' => 'pendiente',
            'referencia_externa' => null,
            'fecha' => now(),
        ]);

        // 2) nroPago = identificador único que volverá en el callback (PedidoID).
        $nroPago = $this->nroPago($venta->id, $pago->id, $pendiente);
        $pago->update(['referencia_externa' => $nroPago]);

        // 3) Se pide el QR a PagoFácil (o placeholder en modo simulado).
        $qr = $this->pagoFacil->generarQr(
            $pendiente,
            "Venta #{$venta->id} - Tu Café",
            $nroPago,
            $this->datosCliente($venta),
        );

        return response()->json([
            'pago_id' => $pago->id,
            'referencia' => $qr['referencia'],
            'qr_base64' => $qr['qr_base64'],
            'monto' => $pendiente,
            'simulado' => $qr['simulado'],
        ], 201);
    }

    /* =================== Plan de pagos en cuotas =================== */

    public function crearPlan(Request $request, Venta $venta): JsonResponse
    {
        if ($denegado = $this->verificarDueño($venta)) {
            return $denegado;
        }
        if ($venta->tipo !== 'credito') {
            return response()->json(['message' => 'Solo las ventas a crédito admiten plan de cuotas.'], 422);
        }
        if ($venta->planPago()->exists()) {
            return response()->json(['message' => 'La venta ya tiene un plan de pagos.'], 422);
        }

        // Crédito fijo: 2 plazos del 50% cada uno.
        $n = 2;
        $total = (float) $venta->total;
        $montoCuota = round($total / $n, 2);

        $plan = DB::transaction(function () use ($venta, $n, $total, $montoCuota) {
            $plan = PlanPago::create([
                'venta_id' => $venta->id,
                'total' => $total,
                'numero_cuotas' => $n,
                'monto_cuota' => $montoCuota,
                'saldo' => $total,
                'estado' => 'activo',
            ]);

            $acumulado = 0;
            for ($i = 1; $i <= $n; $i++) {
                // La última cuota ajusta el redondeo.
                $monto = $i === $n ? round($total - $acumulado, 2) : $montoCuota;
                $acumulado += $monto;

                $plan->cuotas()->create([
                    'numero' => $i,
                    'monto' => $monto,
                    'fecha_vencimiento' => now()->addMonths($i)->toDateString(),
                    'estado' => 'pendiente',
                ]);
            }

            return $plan;
        });

        BitacoraService::registrar('accion', Auth::guard('api')->id(), 'pagos',
            "Creó plan de {$n} cuotas para venta #{$venta->id}");

        return response()->json($plan->load('cuotas'), 201);
    }

    public function plan(Venta $venta): JsonResponse
    {
        $plan = $venta->planPago()->with('cuotas')->first();

        return response()->json($plan);
    }

    public function cobrarCuota(Cuota $cuota): JsonResponse
    {
        if ($cuota->estado === 'pagada') {
            return response()->json(['message' => 'La cuota ya está pagada.'], 422);
        }

        $plan = $cuota->planPago;
        $venta = $plan->venta;

        if ($denegado = $this->verificarDueño($venta)) {
            return $denegado;
        }

        $pago = Pago::create([
            'venta_id' => $venta->id,
            'cuota_id' => $cuota->id,
            'monto' => $cuota->monto,
            'estado' => 'pendiente',
            'referencia_externa' => null,
            'fecha' => now(),
        ]);

        $nroPago = $this->nroPago($venta->id, $pago->id, (float) $cuota->monto);
        $pago->update(['referencia_externa' => $nroPago]);

        $qr = $this->pagoFacil->generarQr(
            (float) $cuota->monto,
            "Cuota {$cuota->numero} - Venta #{$venta->id}",
            $nroPago,
            $this->datosCliente($venta),
        );

        return response()->json([
            'pago_id' => $pago->id,
            'referencia' => $qr['referencia'],
            'qr_base64' => $qr['qr_base64'],
            'monto' => (float) $cuota->monto,
            'simulado' => $qr['simulado'],
        ], 201);
    }

    /* =================== Callback / confirmación =================== */

    /**
     * Webhook de PagoFácil. Confirma el pago de forma asíncrona.
     * Público (lo invoca la pasarela), valida autenticidad por el servicio.
     */
    public function callback(Request $request): JsonResponse
    {
        $payload = $request->all();
        Log::info('PagoFácil callback', $payload);

        // PagoFácil envía PedidoID (el nroPago que generamos) y Estado.
        $pedidoId = $payload['PedidoID'] ?? $payload['pedidoID'] ?? $payload['referencia'] ?? null;
        $estado = (string) ($payload['Estado'] ?? $payload['estado'] ?? '');

        if ($pedidoId) {
            $pago = Pago::where('referencia_externa', $pedidoId)
                ->where('estado', 'pendiente')
                ->first();

            if ($pago) {
                if ($this->pagoFacil->esEstadoRechazado($estado)) {
                    $pago->update(['estado' => 'rechazado']);
                    BitacoraService::registrar('accion', null, 'pagos',
                        "Pago #{$pago->id} rechazado por PagoFácil");
                } elseif ($this->pagoFacil->esEstadoPagado($estado)
                    || $this->pagoFacil->pagoRecibido($this->pagoFacil->consultarTransaccion($pedidoId))) {
                    // Confirma si el estado es "Pagado" o si la consulta muestra
                    // evidencia de pago (PagoFácil a veces deja el estado en "Revisión").
                    $this->confirmarPago($pago);
                }
            }
        }

        // PagoFácil siempre espera esta respuesta (error 0, status 1, values true).
        return response()->json($this->pagoFacil->respuestaCallback());
    }

    /**
     * Endpoint de demostración (modo simulado): confirma manualmente un pago
     * pendiente como si PagoFácil hubiera llamado al callback.
     */
    public function simularConfirmacion(Pago $pago): JsonResponse
    {
        abort_unless($this->pagoFacil->simulado(), 403, 'Solo disponible en modo simulado.');

        if ($pago->estado !== 'pendiente') {
            return response()->json(['message' => 'El pago no está pendiente.'], 422);
        }

        $this->confirmarPago($pago);

        return response()->json(['message' => 'Pago confirmado (simulado).']);
    }

    /**
     * Estado actual del pago (solo BD, sin llamar a PagoFácil). El front lo consulta
     * mientras el QR está abierto para cerrar el modal cuando el callback confirma.
     */
    public function estadoPago(Pago $pago): JsonResponse
    {
        if ($denegado = $this->verificarDueño($pago->venta)) {
            return $denegado;
        }

        return response()->json([
            'estado' => $pago->estado,
            'venta_pagada' => $pago->venta->estado_pago === 'pagado',
        ]);
    }

    /**
     * Verifica un pago consultando a PagoFácil (POST /query-transaction).
     * Útil cuando el callback no puede llegar (ej. localhost sin túnel público).
     */
    public function verificarPago(Pago $pago): JsonResponse
    {
        if ($denegado = $this->verificarDueño($pago->venta)) {
            return $denegado;
        }
        if ($pago->estado !== 'pendiente') {
            return response()->json(['estado' => $pago->estado, 'message' => 'El pago ya fue procesado.']);
        }
        if ($this->pagoFacil->simulado()) {
            return response()->json(['message' => 'En modo simulado usá "Simular confirmación".'], 422);
        }

        $datos = $this->pagoFacil->consultarTransaccion((string) $pago->referencia_externa);
        $estado = $datos['paymentStatus'] ?? null;

        if ($this->pagoFacil->pagoRecibido($datos)) {
            $this->confirmarPago($pago);
        } elseif ($this->pagoFacil->esEstadoRechazado($estado)) {
            $pago->update(['estado' => 'rechazado']);
        }

        return response()->json([
            'estado' => $pago->fresh()->estado,
            'pagofacil_status' => $estado,
            'descripcion' => $datos['paymentStatusDescription'] ?? null,
        ]);
    }

    private function confirmarPago(Pago $pago): void
    {
        DB::transaction(function () use ($pago) {
            $pago->update(['estado' => 'confirmado']);

            // Si corresponde a una cuota, la marca pagada y actualiza el saldo del plan.
            if ($pago->cuota_id) {
                $cuota = $pago->cuota;
                $cuota->update(['estado' => 'pagada', 'pagada_en' => now()]);

                $plan = $cuota->planPago;
                $plan->decrement('saldo', (float) $pago->monto);
                if ((float) $plan->fresh()->saldo <= 0.009) {
                    $plan->update(['saldo' => 0, 'estado' => 'completado']);
                }
            }

            // Si la venta quedó cubierta, marcarla pagada.
            $venta = $pago->venta;
            if ($this->saldoVenta($venta) <= 0.009) {
                $venta->update(['estado_pago' => 'pagado']);
            }

            BitacoraService::registrar('accion', $venta->pedido?->cliente_id, 'pagos',
                "Pago #{$pago->id} confirmado (Bs {$pago->monto}) venta #{$venta->id}");
        });
    }

    /**
     * Un Cliente solo puede operar sobre ventas de sus propios pedidos.
     * Devuelve una respuesta 403 si está denegado, o null si está permitido.
     */
    private function verificarDueño(Venta $venta): ?JsonResponse
    {
        $actor = Auth::guard('api')->user();
        if ($actor->rol_id === Rol::CLIENTE) {
            $clienteId = $venta->pedido()->value('cliente_id');
            if ($clienteId !== $actor->id) {
                return response()->json(['message' => 'No autorizado.'], 403);
            }
        }

        return null;
    }

    /** Saldo pendiente de una venta = total − pagos confirmados. */
    private function saldoVenta(Venta $venta): float
    {
        $pagado = (float) $venta->pagos()->where('estado', 'confirmado')->sum('monto');

        return round((float) $venta->total - $pagado, 2);
    }

    /**
     * Número de pago único que viaja a PagoFácil y vuelve en el callback (PedidoID).
     * Formato: "{ventaId}-{pagoId}-{monto}" (parseable y sin colisiones).
     */
    private function nroPago(int $ventaId, int $pagoId, float $monto): string
    {
        return $ventaId.'-'.$pagoId.'-'.number_format($monto, 2, '.', '');
    }

    /** Datos del cliente de la venta para la pasarela (nombre, ci, teléfono, correo). */
    private function datosCliente(Venta $venta): array
    {
        $cliente = $venta->pedido?->cliente;

        return [
            'nombre' => trim(($cliente->nombre ?? '').' '.($cliente->apellido ?? '')) ?: 'Cliente Tu Café',
            'ci' => $cliente->ci ?? '0',
            'telefono' => $cliente->telefono ?? '00000000',
            'correo' => $cliente->correo ?? 'cliente@tucafe.bo',
            'codigo' => (string) ($cliente->id ?? ''),   // clientCode
        ];
    }
}
