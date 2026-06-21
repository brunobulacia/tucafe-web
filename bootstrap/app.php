<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Inertia: comparte props (usuario, tema, visitas) con cada vista web.
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        // Alias de middleware para control de acceso, auditoría y métricas.
        $middleware->alias([
            'checkRole' => \App\Http\Middleware\CheckRole::class,
            'permiso'   => \App\Http\Middleware\VerificarPermiso::class,
            'bitacora'  => \App\Http\Middleware\RegistrarBitacora::class,
            'visitas'   => \App\Http\Middleware\ContadorVisitas::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
