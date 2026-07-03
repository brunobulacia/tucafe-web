<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BitacoraController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\CocinaController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\MesaController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\PermisoController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VentaController;
use App\Http\Controllers\VisitaController;
use App\Models\Rol;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas API (REST)
|--------------------------------------------------------------------------
| Públicas → auth:api (JWT) → checkRole / permiso (matriz de acceso).
| Se pueblan por caso de uso (CU1–CU8).
*/

Route::get('/ping', fn () => response()->json([
    'app' => config('app.name'),
    'estado' => 'ok',
    'hora' => now()->toIso8601String(),
]));

// Parámetros públicos del negocio (el checkout muestra el costo de envío real).
Route::get('/config-publica', fn () => response()->json([
    'costo_envio' => (float) config('tucafe.costo_envio'),
]));

/* ------------------------- Autenticación (CU1) ------------------------- */
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);   // auto-registro cliente
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:api')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
        Route::put('/perfil', [AuthController::class, 'actualizarPerfil']);      // datos propios
        Route::put('/password', [AuthController::class, 'cambiarPassword']);     // contraseña propia
    });
});

/* ------------------------ Contador de visitas (web 7) ------------------ */
Route::post('/visitas/{pagina}', [VisitaController::class, 'incrementar']);
Route::get('/visitas/{pagina}', [VisitaController::class, 'mostrar']);

/* --------------------- CU2: Catálogo y Menú (público) ------------------ */
Route::get('/catalogo', [CatalogoController::class, 'index']);          // menú dinámico + búsqueda
Route::get('/productos/{producto}', [CatalogoController::class, 'show']);

/* --------------- CU7: Callback público de PagoFácil -------------------- */
Route::post('/pagos/callback', [PagoController::class, 'callback']);

/* --------- CU2: Administración de catálogo (auth + matriz) ------------- */
Route::middleware('auth:api')->group(function () {
    // Categorías
    Route::get('/admin/categorias', [CategoriaController::class, 'index'])
        ->middleware('permiso:catalogo,ver');
    Route::post('/admin/categorias', [CategoriaController::class, 'store'])
        ->middleware('permiso:catalogo,crear');
    Route::put('/admin/categorias/{categoria}', [CategoriaController::class, 'update'])
        ->middleware('permiso:catalogo,editar');
    Route::delete('/admin/categorias/{categoria}', [CategoriaController::class, 'destroy'])
        ->middleware('permiso:catalogo,eliminar');

    // Productos
    Route::get('/admin/productos', [ProductoController::class, 'index'])
        ->middleware('permiso:catalogo,ver');
    Route::post('/admin/productos', [ProductoController::class, 'store'])
        ->middleware('permiso:catalogo,crear');
    Route::put('/admin/productos/{producto}', [ProductoController::class, 'update'])
        ->middleware('permiso:catalogo,editar');
    Route::patch('/admin/productos/{producto}/disponible', [ProductoController::class, 'toggleDisponible'])
        ->middleware('permiso:catalogo,editar');
    Route::delete('/admin/productos/{producto}', [ProductoController::class, 'destroy'])
        ->middleware('permiso:catalogo,eliminar');

    /* ------------------ CU1: Gestión de Usuarios ------------------ */
    Route::get('/admin/roles', fn () => Rol::orderBy('id')->get(['id', 'nombre']))
        ->middleware('permiso:usuarios,ver');
    Route::get('/admin/usuarios', [UsuarioController::class, 'index'])
        ->middleware('permiso:usuarios,ver');
    Route::post('/admin/usuarios', [UsuarioController::class, 'store'])
        ->middleware('permiso:usuarios,crear');
    Route::put('/admin/usuarios/{usuario}', [UsuarioController::class, 'update'])
        ->middleware('permiso:usuarios,editar');
    Route::patch('/admin/usuarios/{usuario}/activo', [UsuarioController::class, 'toggleActivo'])
        ->middleware('permiso:usuarios,editar');

    /* ------------------ CU5: Mesas y Salón ------------------ */
    Route::get('/admin/mesas', [MesaController::class, 'index'])
        ->middleware('permiso:mesas,ver');
    Route::post('/admin/mesas', [MesaController::class, 'store'])
        ->middleware('permiso:mesas,crear');
    Route::put('/admin/mesas/{mesa}', [MesaController::class, 'update'])
        ->middleware('permiso:mesas,editar');
    Route::patch('/admin/mesas/{mesa}/estado', [MesaController::class, 'cambiarEstado'])
        ->middleware('permiso:mesas,editar');
    Route::delete('/admin/mesas/{mesa}', [MesaController::class, 'destroy'])
        ->middleware('permiso:mesas,eliminar');

    /* ------------------ CU3: Pedidos (local + delivery) ------------------ */
    Route::get('/pedidos', [PedidoController::class, 'index'])
        ->middleware('permiso:pedidos,ver');
    Route::get('/pedidos/{pedido}', [PedidoController::class, 'show'])
        ->middleware('permiso:pedidos,ver');
    Route::post('/pedidos', [PedidoController::class, 'store'])
        ->middleware('permiso:pedidos,crear');
    Route::patch('/pedidos/{pedido}/cancelar', [PedidoController::class, 'cancelar'])
        ->middleware('permiso:pedidos,ver');

    // Mesas libres para armar un pedido local (vendedor).
    Route::get('/pedidos-mesas-libres', [MesaController::class, 'index'])
        ->middleware('permiso:pedidos,crear');

    /* ------------------ CU4: Cocina y notificaciones ------------------ */
    Route::get('/cocina/cola', [CocinaController::class, 'cola'])
        ->middleware('permiso:cocina,ver');
    Route::patch('/cocina/{pedido}/iniciar', [CocinaController::class, 'iniciar'])
        ->middleware('permiso:cocina,editar');
    Route::patch('/cocina/{pedido}/listo', [CocinaController::class, 'marcarListo'])
        ->middleware('permiso:cocina,editar');

    /* ------------------ Delivery (despacho a domicilio) ------------------ */
    Route::get('/delivery', [DeliveryController::class, 'index'])
        ->middleware('permiso:delivery,ver');
    Route::patch('/delivery/{delivery}/tomar', [DeliveryController::class, 'tomar'])
        ->middleware('permiso:delivery,editar');
    Route::patch('/delivery/{delivery}/en-camino', [DeliveryController::class, 'enCamino'])
        ->middleware('permiso:delivery,editar');
    Route::patch('/delivery/{delivery}/entregado', [DeliveryController::class, 'entregado'])
        ->middleware('permiso:delivery,editar');
    Route::patch('/delivery/{delivery}/fallido', [DeliveryController::class, 'fallido'])
        ->middleware('permiso:delivery,editar');

    /* ------------------ CU6: Ventas ------------------ */
    Route::get('/ventas', [VentaController::class, 'index'])
        ->middleware('permiso:ventas,ver');
    Route::get('/ventas/{venta}', [VentaController::class, 'show'])
        ->middleware('permiso:ventas,ver');
    Route::post('/pedidos/{pedido}/cerrar-venta', [VentaController::class, 'cerrar'])
        ->middleware('permiso:ventas,crear');

    /* ------------------ CU7: Pagos electrónicos + cuotas ------------------ */
    // Ventas del cliente autenticado (sección "Mis pagos").
    Route::get('/mis-ventas', [VentaController::class, 'misVentas'])
        ->middleware('permiso:pagos,ver');

    // Métodos de pago del usuario (cualquier usuario autenticado gestiona los suyos).
    Route::get('/metodos-pago', [PagoController::class, 'metodos']);
    Route::post('/metodos-pago', [PagoController::class, 'guardarMetodo']);
    Route::delete('/metodos-pago/{metodo}', [PagoController::class, 'eliminarMetodo']);

    // Cobro de ventas y planes de cuotas.
    Route::post('/ventas/{venta}/cobrar', [PagoController::class, 'generarCobroVenta'])
        ->middleware('permiso:pagos,crear');
    Route::get('/ventas/{venta}/plan', [PagoController::class, 'plan'])
        ->middleware('permiso:pagos,ver');
    Route::post('/ventas/{venta}/plan', [PagoController::class, 'crearPlan'])
        ->middleware('permiso:pagos,crear');
    Route::post('/cuotas/{cuota}/cobrar', [PagoController::class, 'cobrarCuota'])
        ->middleware('permiso:pagos,crear');

    // Confirmación manual del pago (solo modo simulado / demo).
    Route::post('/pagos/{pago}/simular-confirmacion', [PagoController::class, 'simularConfirmacion'])
        ->middleware('permiso:pagos,crear');
    // Verificación contra PagoFácil (query-transaction) en modo real.
    Route::post('/pagos/{pago}/verificar', [PagoController::class, 'verificarPago'])
        ->middleware('permiso:pagos,crear');
    // Estado del pago (solo BD) — el front lo consulta mientras el QR está abierto.
    Route::get('/pagos/{pago}/estado', [PagoController::class, 'estadoPago'])
        ->middleware('permiso:pagos,ver');

    /* ------------------ CU8: Reportes y Estadísticas ------------------ */
    Route::get('/reportes/resumen', [ReporteController::class, 'resumen'])
        ->middleware('permiso:reportes,ver');
    Route::get('/reportes/pdf', [ReporteController::class, 'pdf'])
        ->middleware('permiso:reportes,ver');

    /* ------------------ Bitácora (auditoría) ------------------ */
    Route::get('/bitacora', [BitacoraController::class, 'index'])
        ->middleware('permiso:bitacora,ver');

    /* ------------------ Matriz de acceso (configuración) ------------------ */
    Route::get('/permisos/matriz', [PermisoController::class, 'matriz'])
        ->middleware('permiso:permisos,ver');
    Route::put('/permisos/matriz', [PermisoController::class, 'actualizar'])
        ->middleware('permiso:permisos,editar');
});
