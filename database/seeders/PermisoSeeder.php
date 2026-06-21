<?php

namespace Database\Seeders;

use App\Models\Permiso;
use App\Models\Recurso;
use App\Models\Rol;
use Illuminate\Database\Seeder;

class PermisoSeeder extends Seeder
{
    /**
     * Matriz de acceso (rol → recurso → acciones).
     * Letras: v=ver, c=crear, e=editar, d=eliminar.
     */
    public function run(): void
    {
        $matriz = [
            Rol::PROPIETARIO => [
                'usuarios' => 'vced', 'catalogo' => 'vced', 'mesas' => 'vced',
                'pedidos' => 'vced', 'cocina' => 'vced', 'delivery' => 'vced',
                'ventas' => 'vced', 'pagos' => 'vced', 'reportes' => 'vced',
                'bitacora' => 'vced', 'permisos' => 'vced',
            ],
            Rol::VENDEDOR => [
                'usuarios' => 'vc', 'catalogo' => 'v', 'mesas' => 've',
                'pedidos' => 'vced', 'cocina' => 'v', 'delivery' => 've',
                'ventas' => 'vced', 'pagos' => 'vc',
            ],
            Rol::CLIENTE => [
                'catalogo' => 'v', 'pedidos' => 'vc', 'pagos' => 'vc', 'delivery' => 'v',
            ],
            Rol::COCINERO => [
                'cocina' => 've', 'pedidos' => 'v',
            ],
            Rol::REPARTIDOR => [
                'delivery' => 've',
            ],
        ];

        $recursos = Recurso::pluck('id', 'clave');

        foreach ($matriz as $rolId => $accesos) {
            foreach ($accesos as $clave => $letras) {
                if (! isset($recursos[$clave])) {
                    continue;
                }

                Permiso::updateOrCreate(
                    ['rol_id' => $rolId, 'recurso_id' => $recursos[$clave]],
                    [
                        'ver'      => str_contains($letras, 'v'),
                        'crear'    => str_contains($letras, 'c'),
                        'editar'   => str_contains($letras, 'e'),
                        'eliminar' => str_contains($letras, 'd'),
                    ]
                );
            }
        }
    }
}
