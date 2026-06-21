<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * Plantilla raíz cargada en la primera visita.
     */
    protected $rootView = 'app';

    /**
     * Props compartidas con TODAS las páginas Inertia.
     *
     * El usuario autenticado se resuelve desde el guard JWT (`api`) si el token
     * viaja en la cabecera/cookie; en navegación web pública será null.
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'appName' => config('app.name'),
            'auth' => [
                'usuario' => fn () => optional($request->user())->only(
                    ['id', 'nombre', 'apellido', 'correo', 'rol_id']
                ),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
        ]);
    }
}
