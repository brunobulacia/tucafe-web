<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $usuarios = [
            [
                'nombre' => 'Carlos', 'apellido' => 'Vaca Sánchez', 'ci' => '1000001',
                'telefono' => '70000001', 'correo' => 'propietario@tucafe.bo',
                'rol_id' => Rol::PROPIETARIO,
            ],
            [
                'nombre' => 'María', 'apellido' => 'Pérez', 'ci' => '2000002',
                'telefono' => '70000002', 'correo' => 'vendedor@tucafe.bo',
                'rol_id' => Rol::VENDEDOR,
            ],
            [
                'nombre' => 'Ana', 'apellido' => 'Gutiérrez', 'ci' => '3000003',
                'telefono' => '70000003', 'correo' => 'cliente@tucafe.bo',
                'rol_id' => Rol::CLIENTE,
            ],
            [
                'nombre' => 'José', 'apellido' => 'Mendoza', 'ci' => '4000004',
                'telefono' => '70000004', 'correo' => 'cocinero@tucafe.bo',
                'rol_id' => Rol::COCINERO,
            ],
            [
                'nombre' => 'Luis', 'apellido' => 'Flores', 'ci' => '5000005',
                'telefono' => '70000005', 'correo' => 'repartidor@tucafe.bo',
                'rol_id' => Rol::REPARTIDOR,
            ],
        ];

        foreach ($usuarios as $u) {
            Usuario::updateOrCreate(
                ['correo' => $u['correo']],
                array_merge($u, ['password' => 'password', 'activo' => true]),
            );
        }
    }
}
