<?php

namespace Database\Seeders;

use App\Models\Rol;
use Illuminate\Database\Seeder;

class RolSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['id' => Rol::PROPIETARIO, 'nombre' => 'Propietario', 'descripcion' => 'Administrador absoluto del sistema'],
            ['id' => Rol::VENDEDOR,    'nombre' => 'Vendedor',    'descripcion' => 'Operación del salón: pedidos, ventas, cobros'],
            ['id' => Rol::CLIENTE,     'nombre' => 'Cliente',     'descripcion' => 'Consumidor final de la plataforma'],
            ['id' => Rol::COCINERO,    'nombre' => 'Cocinero',    'descripcion' => 'Línea de producción / cocina'],
            ['id' => Rol::REPARTIDOR,  'nombre' => 'Repartidor',  'descripcion' => 'Delivery propio del café'],
        ];

        foreach ($roles as $rol) {
            Rol::updateOrCreate(['id' => $rol['id']], $rol);
        }
    }
}
