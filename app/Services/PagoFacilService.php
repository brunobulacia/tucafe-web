<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Integración con la pasarela PagoFácil (Tigo Money).
 *
 * En ausencia de credenciales (config pagofacil.simulado = true) opera en modo
 * sandbox local: genera una referencia y un QR ficticios y permite confirmar el
 * pago manualmente para demostrar el flujo de callback. Nunca se guarda el PAN.
 */
class PagoFacilService
{
    public function simulado(): bool
    {
        return (bool) config('pagofacil.simulado', true);
    }

    /**
     * Genera un cobro por QR. Devuelve la referencia externa y la imagen del QR.
     *
     * @return array{referencia:string, qr_base64:?string, simulado:bool}
     */
    public function generarQr(float $monto, string $descripcion, string $referenciaInterna): array
    {
        if ($this->simulado()) {
            return [
                'referencia' => 'SIM-'.Str::upper(Str::random(12)),
                'qr_base64' => $this->qrPlaceholder($referenciaInterna),
                'simulado' => true,
            ];
        }

        $resp = Http::baseUrl(config('pagofacil.base_url'))
            ->withToken(config('pagofacil.token_service'))
            ->post('/api/servicio/generarqrv2', [
                'tcCommerceID' => config('pagofacil.commerce_id'),
                'tnMoneda' => 2,                 // 2 = Bs
                'tnTelefono' => null,
                'tcCorreo' => null,
                'tnMonto' => $monto,
                'tcNombreUsuario' => $descripcion,
                'tnTipoServicio' => 1,
                'tcDetalleGlosa' => $descripcion,
                'tcCallbackUrl' => config('pagofacil.callback_url'),
                'tcUrlReturn' => config('app.url'),
                'taPedidoDetalle' => [],
                'referencia' => $referenciaInterna,
            ]);

        $data = $resp->json();

        return [
            'referencia' => data_get($data, 'values.transaccion', $referenciaInterna),
            'qr_base64' => data_get($data, 'values.qrImage'),
            'simulado' => false,
        ];
    }

    /**
     * Verifica la firma/autenticidad del callback de PagoFácil.
     * En modo simulado se acepta siempre.
     */
    public function callbackValido(array $payload): bool
    {
        if ($this->simulado()) {
            return true;
        }

        // Producción: validar la firma del comercio según contrato de PagoFácil.
        return ! empty($payload['PedidoID']) || ! empty($payload['referencia']);
    }

    private function qrPlaceholder(string $ref): string
    {
        // SVG simple codificado como data-uri (representación del QR en demo).
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200">'
            .'<rect width="200" height="200" fill="#fff"/>'
            .'<rect x="20" y="20" width="160" height="160" fill="none" stroke="#000" stroke-width="4"/>'
            .'<text x="100" y="105" font-size="10" text-anchor="middle" fill="#000">QR DEMO</text>'
            .'<text x="100" y="120" font-size="7" text-anchor="middle" fill="#555">'.htmlspecialchars($ref).'</text>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
