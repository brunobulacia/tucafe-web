<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Rutas Web (solo Inertia::render)
|--------------------------------------------------------------------------
| Convención del proyecto-ejemplo: web.php SOLO renderiza páginas Vue.
| Toda la lógica de negocio vive en routes/api.php (controllers REST).
*/

Route::get('/', fn () => Inertia::render('Landing'))->name('landing');

Route::get('/login', fn () => Inertia::render('Login'))->name('login');
Route::get('/registro', fn () => Inertia::render('Register'))->name('registro');

Route::get('/catalogo', fn () => Inertia::render('Catalogo'))->name('catalogo');
Route::get('/carrito', fn () => Inertia::render('Cart'))->name('carrito');
Route::get('/checkout', fn () => Inertia::render('Checkout'))->name('checkout');
Route::get('/mis-pedidos', fn () => Inertia::render('MisPedidos'))->name('mis-pedidos');
Route::get('/mis-pagos', fn () => Inertia::render('MisPagos'))->name('mis-pagos');

Route::get('/home', fn () => Inertia::render('Home'))->name('home');

/* Dashboards (shells Inertia; el acceso a datos lo controla la API por matriz) */
Route::get('/dashboard/catalogo', fn () => Inertia::render('DashboardCatalogo'))->name('dashboard.catalogo');
Route::get('/dashboard/usuarios', fn () => Inertia::render('DashboardUsuarios'))->name('dashboard.usuarios');
Route::get('/dashboard/mesas', fn () => Inertia::render('DashboardMesas'))->name('dashboard.mesas');
Route::get('/dashboard/pedidos', fn () => Inertia::render('DashboardPedidos'))->name('dashboard.pedidos');
Route::get('/dashboard/cocina', fn () => Inertia::render('DashboardCocina'))->name('dashboard.cocina');
Route::get('/dashboard/ventas', fn () => Inertia::render('DashboardVentas'))->name('dashboard.ventas');
Route::get('/dashboard/delivery', fn () => Inertia::render('DashboardDelivery'))->name('dashboard.delivery');
Route::get('/dashboard/pagos', fn () => Inertia::render('MisPagos'))->name('dashboard.pagos');
Route::get('/dashboard/reportes', fn () => Inertia::render('DashboardReportes'))->name('dashboard.reportes');
Route::get('/dashboard/bitacora', fn () => Inertia::render('DashboardBitacora'))->name('dashboard.bitacora');
Route::get('/dashboard/permisos', fn () => Inertia::render('DashboardPermisos'))->name('dashboard.permisos');
