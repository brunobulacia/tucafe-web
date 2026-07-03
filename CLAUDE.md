# CLAUDE.md — Tu Café · Cotoca

Sistema web de gestión de pedidos, delivery y pagos para la cafetería "Tu Café - Cotoca".
Proyecto académico (Tecnología Web). La especificación funcional autoritativa está en
[docs/DESARROLLO_CONTEXTO_CLAUDE_CODE.md](docs/DESARROLLO_CONTEXTO_CLAUDE_CODE.md).

> **Setup desde cero / QR PagoFácil:** [docs/SETUP_QR_PAGOFACIL.md](docs/SETUP_QR_PAGOFACIL.md)
> (plug-and-play, con y sin ngrok). Recorrido de prueba: [docs/GUIA_DE_PRUEBA.md](docs/GUIA_DE_PRUEBA.md).
> Detalle de la integración: [docs/PAGOFACIL_IMPLEMENTACION.md](docs/PAGOFACIL_IMPLEMENTACION.md).

## Stack

- **PHP 8.4 + Laravel 12** — backend REST (capa de negocio + datos, MVC)
- **Inertia.js 2 + Vue 3** — frontend SPA (MVVM)
- **JWT** (`tymon/jwt-auth`) — autenticación por token; `rol_id` viaja en el payload
- **Ziggy** — rutas Laravel disponibles en JS
- **dompdf** (`barryvdh/laravel-dompdf`) — reportes PDF
- **PostgreSQL** — base de datos (`tucafe_db`)
- **CSS único** con 3 temas + accesibilidad (sin framework de utilidades)
- **Lucide** (`lucide-vue-next`) — iconografía. **No usar emojis** en la UI: siempre
  iconos Lucide (`<Coffee/>`, `<Trash2/>`, `<Bike/>`, …).

## Comandos

```bash
# Correr la app (recomendado: UN comando = Vite watch + Laravel)
npm run start          # concurrently: "vite build --watch" + "php artisan serve"
#   → http://127.0.0.1:8000  ·  recompila al guardar, refrescar navegador a mano

# o en dos terminales:
npm run watch          # vite build --watch  (recompila al guardar)
php artisan serve      # http://127.0.0.1:8000

# Build de producción
npm run build

# Base de datos
php artisan migrate:fresh --seed   # recrea esquema + datos demo
php artisan migrate                # aplica migraciones pendientes

# Limpiar cachés tras cambios de config/rutas
php artisan optimize:clear
```

> **NO usar `npm run dev`.** La ruta del proyecto contiene `#` ("Proyecto #2") y eso
> **rompe el dev server de Vite 7**: sirve los módulos sin transformar (`@vite/client`
> 404, "Failed to resolve module specifier 'vue'", pantalla blanca). No se arregla por
> config (probado `server.host`, `cors`, `preserveSymlinks`, symlink sin `#`). **Solución:
> `npm run start`** (Vite `build --watch` + serve). No hay HMR: al guardar, Vite recompila
> en ~1s y se refresca el navegador. Única forma de HMR real: renombrar la carpeta sin `#`.
>
> Si aparece pantalla blanca, borrar `public/hot` (`rm -f public/hot`): ese archivo hace
> que Laravel apunte al dev server roto. El alias `@` → `resources/js` se define con
> `fileURLToPath` en `vite.config.js` (no usar string absoluto, rompe el build).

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
- **Sesión persistida:** `useAuth.js` guarda usuario + permisos en `localStorage`
  (`tc_sesion`) y los **rehidrata de forma síncrona** al cargar la app, así el header
  refleja la sesión al instante (sin parpadeo "Ingresar/Crear cuenta"); luego revalida
  contra `/auth/me`. Las páginas que dependen de la sesión llaman `await iniciar()`.
- **Soft delete:** todo lo que se "elimina" usa `SoftDeletes` (columna `deleted_at`).
  Aplicado a `Categoria`, `Producto`, `Mesa` (las entidades con `destroy`). El registro se
  conserva (no rompe historial de pedidos) y deja de listarse. Si se agrega un nuevo
  `destroy`, usar soft delete también.
- **Sin `alert()`/`confirm()`:** prohibido `window.alert/confirm`. Usar el UI transversal
  `composables/useUI.js`: `useToast()` (`exito/error/info`) y `useConfirm()`
  (`await confirmar({titulo, mensaje, peligro})` → `Promise<boolean>`). Los hosts
  `Components/ToastHost.vue` y `Components/ConfirmDialog.vue` se montan una vez en `AppLayout`.
- **Zona horaria:** el backend queda **siempre en UTC** (`'timezone' => 'UTC'` fijo en
  `config/app.php`; NO setear `APP_TIMEZONE`). Toda fecha que se muestre al usuario pasa por
  `fechaLocal()` de `resources/js/constants.js` (parsea como UTC → muestra `America/La_Paz`).
  Nunca imprimir el string crudo del backend ni serializar en hora local (doble ajuste).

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
- **Métodos de pago (decisión del proyecto):** solo **`efectivo`** y **`qr`**
  (enum `metodo_pago.tipo`). **No existe `tarjeta` ni `billetera`.** El form no pide
  "últimos 4 dígitos".
- **Crédito = plan fijo de 2 cuotas del 50%** cada una (`PagoController::crearPlan`
  fuerza `n = 2`; ya no se pregunta cuántas cuotas).
- **Modo simulado**: si `PAGOFACIL_TOKEN_SERVICE` está vacío, `pagofacil.simulado = true`.
  Genera un QR placeholder y permite confirmar con `POST /api/pagos/{pago}/simular-confirmacion`.
  **Hoy corre en modo simulado** (sin credenciales reales).
- **Callback real**: `POST /api/pagos/callback` (público, sin CSRF). Confirma el pago,
  marca la cuota pagada, actualiza el saldo del plan y, si se cubre el total, marca la
  venta `pagado`.
- **Nunca se guarda el PAN**: solo `ultimos4` + `token_externo` en `metodo_pago`.

## Catálogo: imágenes y rutas (importante para el despliegue)

- **El frontend NUNCA arma rutas de imagen.** El backend devuelve la **URL absoluta** en
  `imagen_url`, generada por el accessor `Producto::getImagenUrlAttribute()` con `asset()`
  (basado en **`APP_URL`**). Así la ruta es correcta en cualquier dominio/subcarpeta.
- **Al desplegar:** setear `APP_URL` a la URL real del servidor, luego
  `php artisan config:clear && php artisan migrate --seed && npm run build`.
  La carpeta `public/images/productos/` debe ser **escribible** (subidas).
- **Imágenes base:** ilustraciones flat **SVG** en `public/images/productos/producto-{id}.svg`
  (una por producto del seeder). `CatalogoSeeder` las asigna; sobreviven a `migrate:fresh`.
- **Subida desde el panel:** `DashboardCatalogo.vue` envía el producto como
  `multipart/form-data` (con `_method=PUT` al editar). `ProductoController::guardarImagen()`
  guarda en `public/images/productos/` como `prod-xxxx.{ext}` (JPG/PNG/WEBP, máx 2 MB) y
  borra la subida anterior. Validación en `ProductoRequest`.

## Diseño / UI (decisiones de esta iteración)

- **Paleta "Naranja apetitoso"** (estilo food-delivery) — NO café/marrón. Primario naranja
  + acento **teal**. Definida en `resources/css/app.css` con custom properties por tema.
  **Contraste verificado WCAG AA** en los 4 temas (el tema *Niños* usa texto oscuro sobre
  naranja vivo para pasar AA). Para enlaces de texto chico hay `--color-enlace`.
- **Favicon:** taza de café sobre círculo naranja — `public/favicon.ico` (16/32/48) +
  `public/favicon.svg` + `theme-color`. Referenciados en `resources/views/app.blade.php`.
- **Iconos:** Lucide (`lucide-vue-next`). **Cero emojis** en la UI.
- **i18n de mensajes de Laravel:** `lang/es.json` traduce los mensajes agregados de
  validación (ej. "(y N errores más)"). En forms, mostrar errores **por campo**, no el
  mensaje agregado.

## Requisitos web transversales

- **Temas + accesibilidad:** `resources/css/app.css` (CSS custom properties) +
  `composables/useTema.js` (persiste en localStorage; día/noche automático por hora).
- **Contador de visitas:** `POST /api/visitas/{pagina}` (upsert); el `AppLayout` lo
  registra al montar y muestra el total en el footer.
- **Búsqueda del negocio:** input en el header de `AppLayout.vue` → `/catalogo?q=`.
- **Bitácora:** `App\Services\BitacoraService::registrar(...)`.
- **Breadcrumbs:** `Components/Breadcrumbs.vue` (auto desde la URL, montado en `AppLayout`).
- **Paginación server-side:** bitácora/ventas/pedidos devuelven `{data, pagina, paginas, total}`
  + filtros `desde/hasta` (día local → UTC en el backend). Front: `Components/Paginador.vue`.
- **Costo de envío:** tarifa del negocio en `config/tucafe.php` (`TUCAFE_COSTO_ENVIO`, hoy Bs 10).
  El backend la aplica **siempre** en `PedidoController::store` e **ignora** lo que mande el
  cliente; el checkout la muestra solo-lectura desde `GET /api/config-publica`.
- **Perfil propio:** `PUT /api/auth/perfil` (nombre/apellido/teléfono) y `PUT /api/auth/password`
  (exige la actual) — modal "Editar perfil" en `Home.vue`, sin ruta nueva.
- **Seguimiento de pedido:** timeline por estados (modal en `MisPedidos.vue`, polling 15 s
  silencioso; los dashboards de cocina/delivery ya refrescaban cada 15 s).

## Usuarios demo (seeder)

Contraseña de todos: `password`.

| Rol | Correo | Auto-registro |
|-----|--------|---------------|
| Propietario | `propietario@tucafe.bo` | no (crea el Propietario) |
| Vendedor | `vendedor@tucafe.bo` | no |
| Cocinero | `cocinero@tucafe.bo` | no |
| Repartidor | `repartidor@tucafe.bo` | no |
| Cliente | `cliente@tucafe.bo` | **sí** (`/registro` es público) |

Solo el **Cliente** se auto-registra (CU1). El personal (Propietario, Vendedor, Cocinero,
Repartidor) lo da de alta el Propietario desde `DashboardUsuarios.vue`.

## Estado vs. requisitos del proyecto

Los **10 requisitos mínimos están cumplidos** y el sistema usa **arquitectura de 3 capas**
(Presentación = `resources/js` Vue/Inertia · Negocio = `app/Http` + `app/Services` ·
Datos = `app/Models` Eloquent + PostgreSQL). `routes/web.php` solo `Inertia::render` (0
queries); la matriz `permiso` alimenta el menú dinámico; bitácora con
`login_ok/login_fallido/logout` + recursos más accedidos; reportes de negocio **y** acceso
en `ReporteController`; visitas en el footer; búsqueda en el header; pagos (métodos + único
QR + plan de cuotas).

> Nota: algunas páginas de la spec figuran "consolidadas", no faltantes: el **QR de pago**
> es un modal dentro de `MisPagos.vue`; **contado/crédito** están unidos en
> `DashboardVentas.vue`.

## Pendiente

**Alto (entregable / despliegue):**
- **Diagramas (ingeniería inversa):** clases (modelos + relaciones), secuencia y
  colaboración (CU1–CU8), despliegue, componentes/paquetes. Generar desde el código
  (Mermaid/PlantUML), no a mano. **Es el principal pendiente.** (El equipo ya diagrama
  navegación en UML: los breadcrumbs solo agregan flechas de retorno, no nodos.)
- **Redesplegar en tecnoweb** con los últimos cambios (`git pull` + `npm run build`;
  ver [docs/DEPLOY_TECNOWEB.md](docs/DEPLOY_TECNOWEB.md)).

**Medio (refuerza la defensa):**
- **PagoFácil real** (hoy simulado; cargar credenciales `PAGOFACIL_*` si lo exigen).

**Bajo (opcional / trabajo futuro declarable):**
- Delivery: reasignación tras **envío fallido** y asignación por despachador (hoy el
  repartidor "toma" envíos).
- **Stock** de productos (hoy solo disponible on/off) y **horario de atención**.
- Recuperación de contraseña ("olvidé mi contraseña").
- **Tests** (solo existe `ExampleTest`).

> Resueltos en la iteración de julio 2026: breadcrumbs, gráficos en reportes (Chart.js +
> rango 7/30/90), paginación+filtros de fecha, modal de producto con drag&drop, chips del
> menú, mesas con transiciones válidas, navbar de una fila (panel de accesibilidad + menú
> de usuario), zona horaria (front convierte), costo de envío del negocio, perfil propio,
> seguimiento de pedido con polling.
