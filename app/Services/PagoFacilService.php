<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Integración con PagoFácil — API v2 (MasterQR). Pago por QR con webhook.
 * Doc: docs/INTEGRACION_QR_PAGOFACIL.md
 *
 * Flujo real:
 *   1. login()            → accessToken (Bearer, se cachea por su vigencia).
 *   2. generarQr()        → POST /generate-qr con un `paymentNumber` (nuestro nroPago)
 *                           que volverá en el callback como `PedidoID`. Devuelve qrBase64.
 *   3. PagoFácil notifica el pago al callback público (PagoController@callback), o se
 *      consulta con consultarTransaccion() (POST /query-transaction).
 *
 * Sin credenciales (config pagofacil.simulado = true) opera en modo sandbox local.
 * Nunca se guarda el PAN.
 */
class PagoFacilService
{
    public function simulado(): bool
    {
        return (bool) config('pagofacil.simulado', true);
    }

    /** Estados de PagoFácil que representan un pago confirmado. */
    public function esEstadoPagado(string|int|null $estado): bool
    {
        $estado = trim(mb_strtolower((string) $estado));

        return in_array($estado, ['2', 'pagado', 'completado', 'procesado', 'confirmado', 'paid', 'completed'], true);
    }

    /** Estados que representan un pago rechazado/cancelado/expirado. */
    public function esEstadoRechazado(string|int|null $estado): bool
    {
        $estado = trim(mb_strtolower((string) $estado));

        return in_array($estado, ['3', '4', '5', 'rechazado', 'fallido', 'cancelado', 'anulado', 'expirado'], true);
    }

    /**
     * Cuerpo de respuesta que PagoFácil espera del callback (HTTP 200).
     */
    public function respuestaCallback(string $mensaje = 'Callback recibido exitosamente'): array
    {
        return ['error' => 0, 'status' => 1, 'message' => $mensaje, 'values' => true];
    }

    private function base(): string
    {
        return rtrim((string) config('pagofacil.base_url'), '/');
    }

    /**
     * Login en PagoFácil → accessToken (Bearer). Se cachea según expiresInMinutes.
     * Las credenciales viajan en las CABECERAS (tcTokenService / tcTokenSecret),
     * con cuerpo vacío (igual que el proyecto de referencia).
     */
    public function token(bool $refrescar = false): ?string
    {
        if ($refrescar) {
            Cache::forget('pagofacil_token');
        }

        return Cache::remember('pagofacil_token', now()->addMinutes(10), function () {
            try {
                $resp = Http::withHeaders([
                    'tcTokenService' => (string) config('pagofacil.token_service'),
                    'tcTokenSecret' => (string) config('pagofacil.token_secret'),
                ])->acceptJson()->timeout(20)->post($this->base().'/login');

                $token = data_get($resp->json(), 'values.accessToken');
                $ttl = (float) data_get($resp->json(), 'values.expiresInMinutes', 15);

                if ($token) {
                    // Re-cachear con la vigencia real (con margen de seguridad).
                    Cache::put('pagofacil_token', $token, now()->addMinutes(max(1, (int) $ttl - 2)));
                } else {
                    Log::warning('PagoFácil login sin accessToken: '.$resp->body());
                }

                return $token ?: null;
            } catch (\Throwable $e) {
                Log::warning('PagoFácil login falló: '.$e->getMessage());

                return null;
            }
        });
    }

    /**
     * Genera un cobro por QR (POST /generate-qr).
     *
     * @param  string  $nroPago  paymentNumber único; vuelve en el callback como PedidoID.
     * @return array{referencia:string, qr_base64:?string, transaction_id:?string, simulado:bool}
     */
    public function generarQr(float $monto, string $descripcion, string $nroPago, array $cliente = []): array
    {
        if ($this->simulado()) {
            return [
                'referencia' => $nroPago,
                'qr_base64' => $this->qrPlaceholder($nroPago),
                'transaction_id' => null,
                'simulado' => true,
            ];
        }

        $token = $this->token();
        if (! $token) {
            return ['referencia' => $nroPago, 'qr_base64' => null, 'transaction_id' => null, 'simulado' => false];
        }

        $monto = round($monto, 2);
        $body = [
            'paymentMethod' => (int) config('pagofacil.payment_method'),
            'clientName' => $cliente['nombre'] ?? 'Cliente Tu Café',
            'documentType' => (int) config('pagofacil.document_type', 1),
            'documentId' => $cliente['ci'] ?? '0',
            'phoneNumber' => $cliente['telefono'] ?? '00000000',
            'email' => $cliente['correo'] ?? 'cliente@tucafe.bo',
            'paymentNumber' => $nroPago,
            'amount' => $monto,
            'currency' => (int) config('pagofacil.currency', 2),
            'clientCode' => (string) ($cliente['codigo'] ?? $nroPago),
            'callbackUrl' => config('pagofacil.callback_url'),
            'orderDetail' => [[
                'serial' => 1,
                'product' => $descripcion,
                'quantity' => 1,
                'price' => $monto,
                'discount' => 0,
                'total' => $monto,
            ]],
        ];

        try {
            $resp = Http::withToken($token)->asJson()->acceptJson()->timeout(25)
                ->post($this->base().'/generate-qr', $body);

            // Token expirado → re-login y reintento único.
            if ($resp->status() === 401 && ($token = $this->token(true))) {
                $resp = Http::withToken($token)->asJson()->acceptJson()->timeout(25)
                    ->post($this->base().'/generate-qr', $body);
            }

            $data = $resp->json();

            // El QR puede venir en `qrImage` o `qrBase64` (se prioriza qrImage).
            $qr = data_get($data, 'values.qrImage') ?? data_get($data, 'values.qrBase64');
            if (! $qr) {
                Log::error('PagoFácil generate-qr sin QR: '.$resp->body());
            }

            return [
                'referencia' => $nroPago,
                'qr_base64' => $this->normalizarQr($qr),
                'transaction_id' => data_get($data, 'values.transactionId'),
                'simulado' => false,
            ];
        } catch (\Throwable $e) {
            Log::error('PagoFácil generarQr falló: '.$e->getMessage());

            return ['referencia' => $nroPago, 'qr_base64' => null, 'transaction_id' => null, 'simulado' => false];
        }
    }

    /**
     * Consulta el estado de una transacción por el paymentNumber del comercio
     * (POST /query-transaction). Devuelve el objeto `values` completo o null.
     */
    public function consultarTransaccion(string $nroPago): ?array
    {
        if ($this->simulado()) {
            return null;
        }

        $token = $this->token();
        if (! $token) {
            return null;
        }

        try {
            $resp = Http::withToken($token)->asJson()->acceptJson()->timeout(20)
                ->post($this->base().'/query-transaction', [
                    'companyTransactionId' => $nroPago,
                ]);

            $values = data_get($resp->json(), 'values');

            return is_array($values) ? $values : null;
        } catch (\Throwable $e) {
            Log::warning('PagoFácil query-transaction falló: '.$e->getMessage());

            return null;
        }
    }

    /**
     * ¿La consulta indica que el pago fue recibido? Verdadero si el estado es "Pagado"
     * (2) o si ya hay evidencia de pago (fecha + datos del pagador). PagoFácil deja
     * algunos pagos en "En Proceso"/"Revisión" aunque el dinero ya se transfirió.
     */
    public function pagoRecibido(?array $values): bool
    {
        if (! $values) {
            return false;
        }
        if ($this->esEstadoPagado($values['paymentStatus'] ?? null)) {
            return true;
        }

        return ! empty($values['paymentDate'])
            && ! empty($values['payerName'] ?? $values['payerAccount'] ?? null);
    }

    /** Devuelve el QR como data-uri listo para <img src>. */
    private function normalizarQr(?string $qr): ?string
    {
        if (! $qr) {
            return null;
        }
        if (Str::startsWith($qr, ['data:image', 'http'])) {
            return $qr;
        }

        return 'data:image/png;base64,'.$qr;
    }

    private function qrPlaceholder(string $ref): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200">'
            .'<rect width="200" height="200" fill="#fff"/>'
            .'<rect x="20" y="20" width="160" height="160" fill="none" stroke="#000" stroke-width="4"/>'
            .'<text x="100" y="105" font-size="10" text-anchor="middle" fill="#000">QR DEMO</text>'
            .'<text x="100" y="120" font-size="7" text-anchor="middle" fill="#555">'.htmlspecialchars($ref).'</text>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
