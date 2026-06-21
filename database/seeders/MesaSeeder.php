<?php

namespace Database\Seeders;

use App\Models\Mesa;
use Illuminate\Database\Seeder;

class MesaSeeder extends Seeder
{
    public function run(): void
    {
        $capacidades = [2, 2, 4, 4, 4, 6, 6, 8];

        foreach ($capacidades as $i => $capacidad) {
            Mesa::updateOrCreate(
                ['numero' => $i + 1],
                ['capacidad' => $capacidad, 'estado' => 'libre'],
            );
        }
    }
}
