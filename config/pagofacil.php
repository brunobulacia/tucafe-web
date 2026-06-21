<?php

return [
    // Credenciales de la pasarela (en .env, nunca en código).
    'base_url' => env('PAGOFACIL_BASE_URL', 'https://serviciostigomoney.pagofacil.com.bo'),
    'token_service' => env('PAGOFACIL_TOKEN_SERVICE'),
    'token_secret' => env('PAGOFACIL_TOKEN_SECRET'),
    'commerce_id' => env('PAGOFACIL_COMMERCE_ID'),
    'callback_url' => env('PAGOFACIL_CALLBACK_URL'),

    // Si no hay credenciales configuradas (null o cadena vacía), el servicio
    // opera en modo simulado (sandbox local) para demostrar el flujo QR/callback.
    'simulado' => env('PAGOFACIL_SIMULADO', empty(env('PAGOFACIL_TOKEN_SERVICE'))),
];
