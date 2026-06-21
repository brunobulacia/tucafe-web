<?php

namespace App\Http\Controllers;

use App\Http\Requests\UsuarioRequest;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\BitacoraService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UsuarioController extends Controller
{
    /**
     * Listado de usuarios. El Vendedor solo gestiona clientes (rol 3);
     * el Propietario ve y gestiona todos.
     */
    public function index(Request $request): JsonResponse
    {
        $actor = Auth::guard('api')->user();

        $usuarios = Usuario::query()
            ->with('rol:id,nombre')
            ->when($request->query('rol_id'), fn ($q, $r) => $q->where('rol_id', $r))
            ->when($request->query('q'), function ($q, $t) {
                $q->where(fn ($w) => $w->where('nombre', 'ilike', "%{$t}%")
                    ->orWhere('apellido', 'ilike', "%{$t}%")
                    ->orWhere('ci', 'ilike', "%{$t}%")
                    ->orWhere('correo', 'ilike', "%{$t}%"));
            })
            // El Vendedor solo ve clientes.
            ->when($actor->rol_id === Rol::VENDEDOR, fn ($q) => $q->where('rol_id', Rol::CLIENTE))
            ->orderBy('apellido')
            ->get()
            ->map(fn ($u) => $this->serializar($u));

        return response()->json($usuarios);
    }

    public function store(UsuarioRequest $request): JsonResponse
    {
        $actor = Auth::guard('api')->user();
        $datos = $request->validated();

        // El Vendedor solo puede registrar clientes.
        if ($actor->rol_id === Rol::VENDEDOR && (int) $datos['rol_id'] !== Rol::CLIENTE) {
            return response()->json(['message' => 'Solo podés registrar clientes.'], 403);
        }

        $datos['activo'] = $datos['activo'] ?? true;
        $usuario = Usuario::create($datos);

        BitacoraService::registrar('accion', $actor->id, 'usuarios', "Alta de usuario #{$usuario->id} ({$usuario->correo})");

        return response()->json($this->serializar($usuario->load('rol:id,nombre')), 201);
    }

    public function update(UsuarioRequest $request, Usuario $usuario): JsonResponse
    {
        $actor = Auth::guard('api')->user();
        $datos = $request->validated();

        if (empty($datos['password'])) {
            unset($datos['password']);   // no cambiar la contraseña si viene vacía
        }

        $usuario->update($datos);

        BitacoraService::registrar('accion', $actor->id, 'usuarios', "Edición de usuario #{$usuario->id}");

        return response()->json($this->serializar($usuario->load('rol:id,nombre')));
    }

    /** Activa/desactiva (baja lógica) en lugar de borrar. */
    public function toggleActivo(Usuario $usuario): JsonResponse
    {
        $actor = Auth::guard('api')->user();

        if ($usuario->id === $actor->id) {
            return response()->json(['message' => 'No podés desactivar tu propia cuenta.'], 422);
        }

        $usuario->update(['activo' => ! $usuario->activo]);

        BitacoraService::registrar('accion', $actor->id, 'usuarios',
            ($usuario->activo ? 'Activó' : 'Desactivó')." usuario #{$usuario->id}");

        return response()->json($this->serializar($usuario->load('rol:id,nombre')));
    }

    private function serializar(Usuario $u): array
    {
        return [
            'id' => $u->id,
            'nombre' => $u->nombre,
            'apellido' => $u->apellido,
            'ci' => $u->ci,
            'telefono' => $u->telefono,
            'correo' => $u->correo,
            'rol_id' => $u->rol_id,
            'rol' => $u->rol?->nombre,
            'activo' => $u->activo,
            'ultimo_acceso' => $u->ultimo_acceso?->toDateTimeString(),
        ];
    }
}
