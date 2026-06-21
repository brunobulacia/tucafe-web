<?php

namespace Database\Seeders;

use App\Models\Recurso;
use Illuminate\Database\Seeder;

class RecursoSeeder extends Seeder
{
    public function run(): void
    {
        $recursos = [
            ['clave' => 'usuarios',  'nombre' => 'Gestión de Usuarios',       'descripcion' => 'CU1: personal y clientes'],
            ['clave' => 'catalogo',  'nombre' => 'Catálogo y Menú',           'descripcion' => 'CU2: categorías y productos'],
            ['clave' => 'mesas',     'nombre' => 'Mesas y Salón',             'descripcion' => 'CU5: infraestructura del salón'],
            ['clave' => 'pedidos',   'nombre' => 'Pedidos',                   'descripcion' => 'CU3: órdenes locales y delivery'],
            ['clave' => 'cocina',    'nombre' => 'Cocina',                    'descripcion' => 'CU4: cola de preparación'],
            ['clave' => 'delivery',  'nombre' => 'Delivery',                  'descripcion' => 'Despacho y envíos a domicilio'],
            ['clave' => 'ventas',    'nombre' => 'Ventas',                    'descripcion' => 'CU6: cierre de pedidos'],
            ['clave' => 'pagos',     'nombre' => 'Pagos',                     'descripcion' => 'CU7: cobros, QR y cuotas'],
            ['clave' => 'reportes',  'nombre' => 'Reportes y Estadísticas',   'descripcion' => 'CU8: analítica gerencial'],
            ['clave' => 'bitacora',  'nombre' => 'Bitácora',                  'descripcion' => 'Auditoría de accesos y acciones'],
            ['clave' => 'permisos',  'nombre' => 'Matriz de Acceso',          'descripcion' => 'Configuración de permisos por rol'],
        ];

        foreach ($recursos as $recurso) {
            Recurso::updateOrCreate(['clave' => $recurso['clave']], $recurso);
        }
    }
}
