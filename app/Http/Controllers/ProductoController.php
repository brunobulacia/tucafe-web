<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductoRequest;
use App\Models\Producto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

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
        $datos = $request->validated();
        unset($datos['imagen']);

        if ($request->hasFile('imagen')) {
            $datos['imagen'] = $this->guardarImagen($request->file('imagen'));
        }

        $producto = Producto::create($datos);

        return response()->json($producto->load('categoria:id,nombre'), 201);
    }

    public function update(ProductoRequest $request, Producto $producto): JsonResponse
    {
        $datos = $request->validated();
        unset($datos['imagen']);

        if ($request->hasFile('imagen')) {
            $datos['imagen'] = $this->guardarImagen($request->file('imagen'), $producto->imagen);
        }

        $producto->update($datos);

        return response()->json($producto->load('categoria:id,nombre'));
    }

    /**
     * Guarda la imagen subida en public/images/productos/ con un nombre único
     * y elimina la anterior si era una subida previa (no las ilustraciones base).
     */
    private function guardarImagen(UploadedFile $archivo, ?string $anterior = null): string
    {
        $destino = public_path('images/productos');
        if (! is_dir($destino)) {
            mkdir($destino, 0755, true);
        }

        $nombre = 'prod-'.Str::random(16).'.'.$archivo->getClientOriginalExtension();
        $archivo->move($destino, $nombre);

        // Borra la imagen anterior solo si fue una subida (prefijo "prod-").
        if ($anterior && str_starts_with($anterior, 'prod-')) {
            @unlink($destino.'/'.$anterior);
        }

        return $nombre;
    }

    /** Alterna la disponibilidad sin necesidad de enviar todo el formulario. */
    public function toggleDisponible(Producto $producto): JsonResponse
    {
        $producto->update(['disponible' => ! $producto->disponible]);

        return response()->json($producto);
    }

    public function destroy(Producto $producto): JsonResponse
    {
        // Soft delete: el registro se conserva (deleted_at) para no romper el
        // historial de pedidos; deja de listarse en catálogo y dashboard.
        $producto->delete();

        return response()->json(['message' => 'Producto eliminado.']);
    }
}
