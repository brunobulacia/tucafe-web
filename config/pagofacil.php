<?php

return [
    // API v2 de PagoFácil (MasterQR). Credenciales en .env, nunca en código.
    'base_url' => env('PAGOFACIL_BASE_URL', 'https://masterqr.pagofacil.com.bo/api/services/v2'),
    'token_service' => env('PAGOFACIL_TOKEN_SERVICE'),
    'token_secret' => env('PAGOFACIL_TOKEN_SECRET'),

    // paymentMethodId habilitado para el comercio (se obtiene de /list-enabled-services).
    'payment_method' => env('PAGOFACIL_PAYMENT_METHOD'),
    'document_type' => (int) env('PAGOFACIL_DOCUMENT_TYPE', 1),
    'currency' => (int) env('PAGOFACIL_CURRENCY', 2),   // 2 = BOB

    'callback_url' => env('PAGOFACIL_CALLBACK_URL'),

    // Si no hay credenciales (token vacío), el servicio opera en modo simulado
    // (sandbox local) para demostrar el flujo QR/callback sin conexión real.
    'simulado' => env('PAGOFACIL_SIMULADO', empty(env('PAGOFACIL_TOKEN_SERVICE'))),
];
