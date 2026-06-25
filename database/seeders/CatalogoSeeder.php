<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Seeder;

class CatalogoSeeder extends Seeder
{
    public function run(): void
    {
        $catalogo = [
            'Cafés' => [
                ['Café americano', 'Café negro recién pasado', 12.00],
                ['Capuchino', 'Espresso con leche espumada', 18.00],
                ['Latte', 'Café con leche cremoso', 18.00],
            ],
            'Repostería' => [
                ['Cuñapé', 'Pan de queso cruceño', 5.00],
                ['Torta de chocolate', 'Porción de torta húmeda', 20.00],
                ['Cheesecake', 'Porción con frutos rojos', 25.00],
            ],
            'Bebidas frías' => [
                ['Jugo de naranja', 'Exprimido natural', 14.00],
                ['Frappé de café', 'Café helado batido', 22.00],
            ],
            'Salados' => [
                ['Empanada de queso', 'Horneada al momento', 8.00],
                ['Sándwich de pollo', 'Con vegetales frescos', 24.00],
            ],
        ];

        foreach ($catalogo as $nombreCat => $productos) {
            $categoria = Categoria::updateOrCreate(
                ['nombre' => $nombreCat],
                ['activa' => true],
            );

            foreach ($productos as [$nombre, $desc, $precio]) {
                $producto = Producto::updateOrCreate(
                    ['nombre' => $nombre],
                    [
                        'descripcion' => $desc,
                        'precio' => $precio,
                        'disponible' => true,
                        'categoria_id' => $categoria->id,
                    ],
                );

                // Ilustración SVG pregenerada en public/images/productos/.
                $imagen = "producto-{$producto->id}.svg";
                if (file_exists(public_path("images/productos/{$imagen}"))) {
                    $producto->update(['imagen' => $imagen]);
                }
            }
        }
    }
}
