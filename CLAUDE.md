# CLAUDE.md — Tu Café · Cotoca

Sistema web de gestión de pedidos, delivery y pagos para la cafetería "Tu Café - Cotoca".
Proyecto académico (Tecnología Web). La especificación funcional autoritativa está en
[docs/DESARROLLO_CONTEXTO_CLAUDE_CODE.md](docs/DESARROLLO_CONTEXTO_CLAUDE_CODE.md).

## Stack

- **PHP 8.4 + Laravel 12** — backend REST (capa de negocio + datos, MVC)
- **Inertia.js 2 + Vue 3** — frontend SPA (MVVM)
- **JWT** (`tymon/jwt-auth`) — autenticación por token; `rol_id` viaja en el payload
- **Ziggy** — rutas Laravel disponibles en JS
- **dompdf** (`barryvdh/laravel-dompdf`) — reportes PDF
- **PostgreSQL** — base de datos (`tucafe_db`)
- **CSS único** con 3 temas + accesibilidad (sin framework de utilidades)

## Comandos

```bash
# Desarrollo (dos terminales)
npm run dev            # Vite (HMR)
php artisan serve      # http://127.0.0.1:8000

# Build de producción
npm run build

# Base de datos
php artisan migrate:fresh --seed   # recrea esquema + datos demo
php artisan migrate                # aplica migraciones pendientes

# Limpiar cachés tras cambios de config/rutas
php artisan optimize:clear
```

> **Nota Vite:** la ruta del proyecto contiene `#` ("Proyecto #2"). Vite emite un warning
> pero compila bien. El alias `@` → `resources/js` se define con `fileURLToPath` en
> `vite.config.js` (no usar string absoluto, rompe el build).

## Convenciones de arquitectura

- **`routes/web.php` SOLO hace `Inertia::render('Pagina')`.** Toda la lógica de negocio
  vive en `routes/api.php` (controllers REST). Las páginas Vue son shells; el acceso a
  datos lo controla la API.
- **Modelos Eloquent**: `protected $table` en **singular** (`usuario`, `pedido`…),
  `$primaryKey = 'id'`, `$timestamps = false` en tablas de catálogo/lookup.
- **Autenticación**: guard `api` (driver `jwt`). El usuario es `App\Models\Usuario`
  (implements `JWTSubject`); `getJWTCustomClaims()` retorna `['rol_id' => ...]`.
- **Validación**: FormRequests con `messages()` en **español** en todos los formularios.
- **Frontend consume la API** con `resources/js/composables/useApi.js` (axios + token JWT
  desde localStorage). El estado de sesión está en `useAuth.js`.

## Control de acceso (dos capas)

1. **`checkRole:1,2`** — primera barrera por `rol_id` (middleware `CheckRole`).
2. **`permiso:recurso,accion`** — control fino por matriz de acceso (middleware
   `VerificarPermiso`). Acciones: `ver|crear|editar|eliminar`. La matriz vive en la tabla
   `permiso` (rol × recurso) y la sirve `App\Services\PermisoService` (cache 5 min;
   invalidar con `PermisoService::olvidar($rolId)` al editarla).

En el frontend, `useAuth().puede(recurso, accion)` condiciona el menú dinámico y los botones.

## Roles (App\Models\Rol)

| id | rol | |
|----|-----|---|
| 1 | Propietario | admin absoluto, configura la matriz |
| 2 | Vendedor | pedidos, ventas, cobros, registra clientes |
| 3 | Cliente | menú, pedidos propios (delivery), pagos |
| 4 | Cocinero | cola de cocina |
| 5 | Repartidor | envíos asignados |

## Casos de uso → archivos clave

| CU | Backend | Frontend |
|----|---------|----------|
| CU1 Usuarios | `UsuarioController` | `DashboardUsuarios.vue` |
| CU2 Catálogo + búsqueda | `CatalogoController`, `CategoriaController`, `ProductoController` | `Catalogo.vue`, `DashboardCatalogo.vue` |
| CU3 Pedidos + Delivery | `PedidoController` | `Cart.vue`, `Checkout.vue`, `MisPedidos.vue`, `DashboardPedidos.vue` |
| CU4 Cocina | `CocinaController` | `DashboardCocina.vue` |
| CU5 Mesas | `MesaController` | `DashboardMesas.vue` |
| CU6 Ventas | `VentaController` | `DashboardVentas.vue` |
| CU7 Pagos + cuotas | `PagoController`, `PagoFacilService` | `MisPagos.vue` |
| CU8 Reportes | `ReporteController` (+ `resources/views/reportes/resumen.blade.php`) | `DashboardReportes.vue` |
| Delivery | `DeliveryController` | `DashboardDelivery.vue` |
| Bitácora / Matriz | `BitacoraController`, `PermisoController` | `DashboardBitacora.vue`, `DashboardPermisos.vue` |

## Máquinas de estado

- **Pedido:** `pendiente → en_preparacion → listo → entregado` (o `cancelado`)
- **Delivery:** `pendiente → asignado → en_camino → entregado` (o `fallido`/`cancelado`)
- **Mesa:** `libre ↔ ocupada` / `reservada`
- **Venta.estado_pago:** `pendiente → pagado`
- **Plan de pago:** `activo → completado` (o `en_mora`/`cancelado`)
- **Cuota:** `pendiente → pagada` (o `vencida`)

## Pagos (PagoFácil)

- Config en `config/pagofacil.php`; credenciales en `.env` (`PAGOFACIL_*`), nunca en código.
- **Modo simulado**: si `PAGOFACIL_TOKEN_SERVICE` está vacío, `pagofacil.simulado = true`.
  Genera un QR placeholder y permite confirmar con `POST /api/pagos/{pago}/simular-confirmacion`.
- **Callback real**: `POST /api/pagos/callback` (público, sin CSRF). Confirma el pago,
  marca la cuota pagada, actualiza el saldo del plan y, si se cubre el total, marca la
  venta `pagado`.
- **Nunca se guarda el PAN**: solo `ultimos4` + `token_externo` en `metodo_pago`.

## Requisitos web transversales

- **Temas + accesibilidad:** `resources/css/app.css` (CSS custom properties) +
  `composables/useTema.js` (persiste en localStorage; día/noche automático por hora).
- **Contador de visitas:** `POST /api/visitas/{pagina}` (upsert); el `AppLayout` lo
  registra al montar y muestra el total en el footer.
- **Búsqueda del negocio:** input en el header de `AppLayout.vue` → `/catalogo?q=`.
- **Bitácora:** `App\Services\BitacoraService::registrar(...)`.

## Usuarios demo (seeder)

Password de todos: `password`.
`propietario@tucafe.bo` · `vendedor@tucafe.bo` · `cliente@tucafe.bo` ·
`cocinero@tucafe.bo` · `repartidor@tucafe.bo`

## Pendiente (por ingeniería inversa, según la spec)

Diagramas de colaboración, secuencia, clases, despliegue y componentes — se generan a
partir del código ya implementado, no se escriben a mano.
