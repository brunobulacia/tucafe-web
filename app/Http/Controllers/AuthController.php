<?php

namespace App\Http\Controllers;

use App\Http\Requests\CambioPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\PerfilRequest;
use App\Http\Requests\RegistroRequest;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\BitacoraService;
use App\Services\PermisoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Registro de usuario. El auto-registro público SIEMPRE crea un Cliente;
     * solo el Propietario (vía UsuarioController) puede asignar otros roles.
     */
    public function register(RegistroRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $datos['rol_id'] = Rol::CLIENTE;          // auto-registro = cliente
        $datos['activo'] = true;

        $usuario = Usuario::create($datos);

        BitacoraService::registrar('accion', $usuario->id, 'usuarios', 'Auto-registro de cliente');

        $token = Auth::guard('api')->login($usuario);

        return $this->respuestaToken($token, $usuario, 201);
    }

    /**
     * Login con correo + contraseña → token JWT (rol_id en el payload).
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credenciales = $request->validated();

        $usuario = Usuario::where('correo', $credenciales['correo'])->first();

        if (! $usuario || ! Auth::guard('api')->validate($credenciales)) {
            BitacoraService::registrar(
                'login_fallido',
                $usuario?->id,
                'auth',
                "Intento fallido para: {$credenciales['correo']}",
            );

            return response()->json(['message' => 'Credenciales incorrectas.'], 401);
        }

        if (! $usuario->activo) {
            BitacoraService::registrar('login_fallido', $usuario->id, 'auth', 'Cuenta inactiva');

            return response()->json(['message' => 'Tu cuenta está inactiva. Contacta al administrador.'], 403);
        }

        $token = Auth::guard('api')->login($usuario);
        $usuario->forceFill(['ultimo_acceso' => now()])->save();

        BitacoraService::registrar('login_ok', $usuario->id, 'auth', 'Inicio de sesión');

        return $this->respuestaToken($token, $usuario);
    }

    /**
     * Usuario autenticado + su matriz de permisos (para el frontend).
     */
    public function me(): JsonResponse
    {
        $usuario = Auth::guard('api')->user()->load('rol');

        return response()->json([
            'usuario' => $this->serializar($usuario),
            'permisos' => PermisoService::matrizDeRol($usuario->rol_id),
        ]);
    }

    public function logout(): JsonResponse
    {
        $usuario = Auth::guard('api')->user();
        BitacoraService::registrar('logout', $usuario?->id, 'auth', 'Cierre de sesión');

        Auth::guard('api')->logout();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    public function refresh(): JsonResponse
    {
        $token = Auth::guard('api')->refresh();
        $usuario = Auth::guard('api')->user();

        return $this->respuestaToken($token, $usuario);
    }

    /**
     * El usuario autenticado edita sus propios datos de contacto.
     */
    public function actualizarPerfil(PerfilRequest $request): JsonResponse
    {
        $usuario = Auth::guard('api')->user();
        $usuario->update($request->validated());

        BitacoraService::registrar('accion', $usuario->id, 'auth', 'Actualizó su perfil');

        return response()->json([
            'message' => 'Perfil actualizado.',
            'usuario' => $this->serializar($usuario->fresh('rol')),
        ]);
    }

    /**
     * Cambio de contraseña del usuario autenticado (exige la actual).
     */
    public function cambiarPassword(CambioPasswordRequest $request): JsonResponse
    {
        $usuario = Auth::guard('api')->user();

        if (! Hash::check($request->input('password_actual'), $usuario->password)) {
            return response()->json([
                'errors' => ['password_actual' => ['La contraseña actual no es correcta.']],
            ], 422);
        }

        $usuario->update(['password' => $request->input('password')]); // cast 'hashed' del modelo

        BitacoraService::registrar('accion', $usuario->id, 'auth', 'Cambió su contraseña');

        return response()->json(['message' => 'Contraseña actualizada.']);
    }

    /* ------------------------------------------------------------------ */

    private function respuestaToken(string $token, Usuario $usuario, int $status = 200): JsonResponse
    {
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => Auth::guard('api')->factory()->getTTL() * 60,
            'usuario' => $this->serializar($usuario->load('rol')),
            'permisos' => PermisoService::matrizDeRol($usuario->rol_id),
        ], $status);
    }

    private function serializar(Usuario $usuario): array
    {
        return [
            'id' => $usuario->id,
            'nombre' => $usuario->nombre,
            'apellido' => $usuario->apellido,
            'correo' => $usuario->correo,
            'ci' => $usuario->ci,
            'telefono' => $usuario->telefono,
            'rol_id' => $usuario->rol_id,
            'rol' => $usuario->rol?->nombre,
        ];
    }
}
