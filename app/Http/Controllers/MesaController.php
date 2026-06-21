<?php

namespace App\Http\Controllers;

use App\Http\Requests\MesaRequest;
use App\Models\Mesa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MesaController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Mesa::orderBy('numero')->get());
    }

    public function store(MesaRequest $request): JsonResponse
    {
        $mesa = Mesa::create($request->validated() + ['estado' => 'libre']);

        return response()->json($mesa, 201);
    }

    public function update(MesaRequest $request, Mesa $mesa): JsonResponse
    {
        $mesa->update($request->validated());

        return response()->json($mesa);
    }

    /** Cambia el estado (libre/ocupada/reservada) en tiempo real. */
    public function cambiarEstado(Request $request, Mesa $mesa): JsonResponse
    {
        $datos = $request->validate(
            ['estado' => ['required', Rule::in(['libre', 'ocupada', 'reservada'])]],
            ['estado.required' => 'Debe indicar el nuevo estado.'],
        );

        // No permitir ocupar una mesa que ya está ocupada.
        if ($datos['estado'] === 'ocupada' && $mesa->estado === 'ocupada') {
            return response()->json(['message' => 'La mesa ya está ocupada.'], 422);
        }

        $mesa->update($datos);

        return response()->json($mesa);
    }

    public function destroy(Mesa $mesa): JsonResponse
    {
        if ($mesa->pedidos()->whereIn('estado', ['pendiente', 'en_preparacion', 'listo'])->exists()) {
            return response()->json(['message' => 'No se puede eliminar: la mesa tiene pedidos activos.'], 422);
        }

        $mesa->delete();

        return response()->json(['message' => 'Mesa eliminada.']);
    }
}
