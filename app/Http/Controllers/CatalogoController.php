<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogoController extends Controller
{
    /**
     * Menú público dinámico: categorías activas con sus productos disponibles.
     * Soporta búsqueda del negocio (?q=) por nombre de producto o categoría.
     */
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $categorias = Categoria::query()
            ->where('activa', true)
            ->with(['productos' => function ($query) use ($q) {
                $query->where('disponible', true);
                if ($q !== '') {
                    $query->where('nombre', 'ilike', "%{$q}%");
                }
                $query->orderBy('nombre');
            }])
            ->orderBy('nombre')
            ->get();

        // Si hay búsqueda, también filtra por nombre de categoría y descarta vacías.
        if ($q !== '') {
            $categorias = $categorias->filter(function ($cat) use ($q) {
                $coincideCat = mb_stripos($cat->nombre, $q) !== false;
                return $coincideCat || $cat->productos->isNotEmpty();
            })->values();

            // Para categorías que coinciden por nombre, recargar todos sus productos disponibles.
            $categorias->each(function ($cat) use ($q) {
                if (mb_stripos($cat->nombre, $q) !== false && $cat->productos->isEmpty()) {
                    $cat->setRelation('productos', $cat->productos()->where('disponible', true)->orderBy('nombre')->get());
                }
            });
        }

        return response()->json([
            'q' => $q,
            'categorias' => $categorias->map(fn ($cat) => [
                'id' => $cat->id,
                'nombre' => $cat->nombre,
                'descripcion' => $cat->descripcion,
                'productos' => $cat->productos->map(fn ($p) => $this->producto($p)),
            ]),
        ]);
    }

    /**
     * Detalle de un producto disponible (público).
     */
    public function producto(Producto $producto): array
    {
        return [
            'id' => $producto->id,
            'nombre' => $producto->nombre,
            'descripcion' => $producto->descripcion,
            'precio' => (float) $producto->precio,
            'imagen' => $producto->imagen,
            'imagen_url' => $producto->imagen_url,
            'categoria_id' => $producto->categoria_id,
        ];
    }

    public function show(Producto $producto): JsonResponse
    {
        abort_unless($producto->disponible, 404, 'Producto no disponible.');

        return response()->json($this->producto($producto->load('categoria')));
    }
}
