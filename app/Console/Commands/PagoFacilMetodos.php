<?php

namespace App\Console\Commands;

use App\Services\PagoFacilService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Lista los métodos de pago QR habilitados del comercio (POST /list-enabled-services)
 * para obtener el `paymentMethodId` que va en PAGOFACIL_PAYMENT_METHOD.
 *
 *   php artisan pagofacil:metodos
 *
 * Requiere PAGOFACIL_TOKEN_SERVICE y PAGOFACIL_TOKEN_SECRET en .env.
 */
class PagoFacilMetodos extends Command
{
    protected $signature = 'pagofacil:metodos';

    protected $description = 'Lista los métodos de pago QR habilitados (paymentMethodId) en PagoFácil';

    public function handle(PagoFacilService $pagoFacil): int
    {
        if (! config('pagofacil.token_service') || ! config('pagofacil.token_secret')) {
            $this->error('Faltan PAGOFACIL_TOKEN_SERVICE / PAGOFACIL_TOKEN_SECRET en .env');

            return self::FAILURE;
        }

        $this->info('Autenticando en PagoFácil…');
        $token = $pagoFacil->token();
        if (! $token) {
            $this->error('No se pudo obtener el accessToken. Revisá las credenciales y la URL base.');

            return self::FAILURE;
        }

        $base = rtrim((string) config('pagofacil.base_url'), '/');
        $resp = Http::withToken($token)->asJson()->acceptJson()->timeout(20)
            ->post($base.'/list-enabled-services');

        $metodos = data_get($resp->json(), 'values');
        if (! is_array($metodos) || empty($metodos)) {
            $this->error('No se recibieron métodos. Respuesta: '.$resp->body());

            return self::FAILURE;
        }

        $this->table(
            ['paymentMethodId', 'Nombre', 'Moneda', 'Máx/día', 'Máx/transacción'],
            collect($metodos)->map(fn ($m) => [
                data_get($m, 'paymentMethodId'),
                data_get($m, 'paymentMethodName'),
                data_get($m, 'currencyName'),
                data_get($m, 'maxAmountPerDay'),
                data_get($m, 'maxAmountPerTransaction'),
            ])->all(),
        );

        $this->newLine();
        $this->info('Copiá el paymentMethodId que quieras usar en .env:');
        $this->line('  PAGOFACIL_PAYMENT_METHOD='.data_get($metodos, '0.paymentMethodId'));

        return self::SUCCESS;
    }
}
