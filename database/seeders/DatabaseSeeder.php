<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos base del sistema (Tu Café - Cotoca).
     */
    public function run(): void
    {
        $this->call([
            RolSeeder::class,
            RecursoSeeder::class,
            PermisoSeeder::class,
            UsuarioSeeder::class,
            CatalogoSeeder::class,
            MesaSeeder::class,
        ]);
    }
}
