<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductoRequest;
use App\Models\Producto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    /** Listado completo para el dashboard (incluye no disponibles). */
    public function index(Request $request): JsonResponse
    {
        $productos = Producto::query()
            ->with('categoria:id,nombre')
            ->when($request->query('categoria_id'), fn ($q, $c) => $q->where('categoria_id', $c))
            ->when($request->query('q'), fn ($q, $t) => $q->where('nombre', 'ilike', "%{$t}%"))
            ->orderBy('nombre')
            ->get();

        return response()->json($productos);
    }

    public function store(ProductoRequest $request): JsonResponse
    {
        $producto = Producto::create($request->validated());

        return response()->json($producto->load('categoria:id,nombre'), 201);
    }

    public function update(ProductoRequest $request, Producto $producto): JsonResponse
    {
        $producto->update($request->validated());

        return response()->json($producto->load('categoria:id,nombre'));
    }

    /** Alterna la disponibilidad sin necesidad de enviar todo el formulario. */
    public function toggleDisponible(Producto $producto): JsonResponse
    {
        $producto->update(['disponible' => ! $producto->disponible]);

        return response()->json($producto);
    }

    public function destroy(Producto $producto): JsonResponse
    {
        // Si el producto ya fue pedido, lo marcamos como no disponible en vez de borrar.
        if ($producto->detalles()->exists()) {
            $producto->update(['disponible' => false]);

            return response()->json([
                'message' => 'El producto tiene pedidos asociados; se marcó como no disponible.',
            ]);
        }

        $producto->delete();

        return response()->json(['message' => 'Producto eliminado.']);
    }
}
