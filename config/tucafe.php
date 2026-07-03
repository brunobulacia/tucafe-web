<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Parámetros del negocio
    |--------------------------------------------------------------------------
    |
    | costo_envio: tarifa plana de delivery en Bs. La fija el negocio (aquí o
    | vía TUCAFE_COSTO_ENVIO en el .env); el backend la aplica SIEMPRE en el
    | servidor e ignora cualquier monto que mande el cliente.
    |
    */

    'costo_envio' => (float) env('TUCAFE_COSTO_ENVIO', 10),
];
