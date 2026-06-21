# Tu Café - Cotoca | Sistema Web — Especificación de Desarrollo

> **Propósito:** contexto completo y autoritativo para el desarrollo del sistema web
> (Claude Code). Cubre el flujo de **Captura de Requisitos** del PUDS (actores, casos
> de uso, priorización y los 8 CU detallados), el stack, la arquitectura MVC-MVVM y el
> modelo de datos.
>
> **Estructura de carpetas y convenciones:** se replica la organización del
> *proyecto-ejemplo* (Laravel 12 + Inertia + Vue + JWT) que tuvo buenas revisiones —
> mismo stack y mismos requisitos funcionales, distinta idea de negocio.
>
> Lo puramente gráfico (diagramas de colaboración, secuencia, despliegue, clases) se
> obtendrá luego por **ingeniería inversa** sobre el código implementado.

---

## 0. Visión General

**El sistema.** Es un **sitio web** de gestión de pedidos y delivery con base de datos,
**arquitectura de tres capas** y patrón **MVC-MVVM**, organizado en torno a **8 casos
de uso** de negocio e incorporando **Delivery** y los requisitos web (multi-tema,
accesibilidad, bitácora, matriz de acceso, contador de visitas, búsqueda, estadísticas
y pagos electrónicos con plan de pagos).

**El negocio.** "Tu Café - Cotoca": cafetería/repostería tradicional de la familia
Vaca Sánchez, frente a la Plaza Principal de Cotoca. Administración rotativa semanal
entre dos copropietarios, cada uno con su equipo de cocineras y meseras por turno.
Problema a resolver: gestión manual de pedidos, mesas, cobros, deudores y la
distribución a domicilio.

**Stack objetivo (idéntico al proyecto-ejemplo):**
- **PHP 8.2 + Laravel 12** — backend, capa de negocio + datos (MVC)
- **Inertia.js 2** — puente SPA entre Laravel y Vue
- **Vue** — frontend reactivo (MVVM)
- **JWT** (`tymon/jwt-auth`) — autenticación por token con `rol_id` en el payload
- **Ziggy** — rutas Laravel disponibles en JS
- **dompdf** — generación de reportes PDF
- **PostgreSQL** — base de datos
- **CSS único** con 3 temas + accesibilidad

---

## 1. Estructura de Carpetas (convención del proyecto-ejemplo)

```
tu-cafe-web/
├── app/
│   ├── Http/
│   │   ├── Controllers/          # un controller REST por entidad/recurso
│   │   │   ├── AuthController.php         # register, login, logout (JWT)
│   │   │   ├── UsuarioController.php
│   │   │   ├── CategoriaController.php
│   │   │   ├── ProductoController.php
│   │   │   ├── CatalogoController.php     # menú público dinámico + búsqueda
│   │   │   ├── MesaController.php
│   │   │   ├── PedidoController.php
│   │   │   ├── CocinaController.php       # cola de cocina, cambios de estado
│   │   │   ├── DeliveryController.php     # NUEVO: envíos a domicilio
│   │   │   ├── VentaController.php
│   │   │   ├── PagoController.php         # PagoFácil: generarQR, callback, estado
│   │   │   ├── ReporteController.php      # estadísticas (negocio + acceso)
│   │   │   ├── BitacoraController.php     # auditoría
│   │   │   └── ImagenController.php       # subida de imágenes de productos
│   │   └── Middleware/
│   │       ├── CheckRole.php              # control de acceso por rol_id (JWT)
│   │       ├── RegistrarBitacora.php      # NUEVO: log de accesos/acciones
│   │       ├── ContadorVisitas.php        # NUEVO: incrementa visitas por ruta
│   │       └── HandleInertiaRequests.php  # shared props (usuario, tema, visitas)
│   ├── Models/                   # Eloquent, tabla singular, sin timestamps
│   │   ├── Rol.php
│   │   ├── Usuario.php           # implements JWTSubject
│   │   ├── Categoria.php
│   │   ├── Producto.php
│   │   ├── Mesa.php
│   │   ├── Pedido.php
│   │   ├── DetallePedido.php
│   │   ├── Venta.php
│   │   ├── Pago.php
│   │   ├── Delivery.php          # NUEVO
│   │   ├── MetodoPago.php        # NUEVO
│   │   ├── PlanPago.php          # NUEVO
│   │   ├── Cuota.php             # NUEVO
│   │   ├── Recurso.php           # NUEVO (matriz de acceso)
│   │   ├── Permiso.php           # NUEVO (matriz de acceso)
│   │   ├── Bitacora.php          # NUEVO
│   │   └── Visita.php            # NUEVO
│   └── Providers/
├── database/
│   ├── migrations/               # una migración por tabla
│   ├── seeders/
│   │   └── DatabaseSeeder.php     # roles, categorías, propietario, recursos, permisos
│   └── factories/
├── resources/
│   ├── css/
│   │   └── app.css               # estilo único + variables de tema
│   └── js/
│       ├── app.js
│       ├── bootstrap.js
│       ├── Layouts/
│       │   └── AppLayout.vue      # header (búsqueda), footer (contador visitas), selector de tema
│       ├── Pages/                 # una página Vue por vista
│       │   ├── Landing.vue
│       │   ├── Login.vue
│       │   ├── Register.vue
│       │   ├── Home.vue
│       │   ├── Catalogo.vue            # menú dinámico + búsqueda
│       │   ├── ProductoDetalle.vue
│       │   ├── Cart.vue                # carrito / armado de pedido
│       │   ├── Checkout.vue            # local vs delivery, tipo de pago
│       │   ├── MisPedidos.vue
│       │   ├── MisPagos.vue            # métodos de pago + plan de cuotas
│       │   ├── PagoQR.vue
│       │   ├── PagoCreditoQR.vue
│       │   ├── SeguimientoDelivery.vue
│       │   ├── Dashboard.vue           # panel del Propietario
│       │   ├── DashboardUsuarios.vue
│       │   ├── DashboardCategorias.vue
│       │   ├── DashboardProductos.vue
│       │   ├── DashboardMesas.vue
│       │   ├── DashboardPedidos.vue
│       │   ├── DashboardCocina.vue
│       │   ├── DashboardDelivery.vue
│       │   ├── DashboardVentasContado.vue
│       │   ├── DashboardVentasCredito.vue
│       │   ├── DashboardReportes.vue
│       │   └── DashboardBitacora.vue
│       └── composables/
│           └── useApi.js          # cliente HTTP con token JWT
├── routes/
│   ├── web.php                    # solo Inertia::render de cada página
│   ├── api.php                    # endpoints REST (públicos + auth:api + CheckRole)
│   └── console.php
├── public/
│   ├── css/styles.css
│   └── images/productos/
└── composer.json
```

**Convenciones heredadas del ejemplo:**
- `web.php` **solo** hace `Inertia::render('Pagina')`. **Toda** la lógica vive en
  `api.php` con controllers REST.
- Autenticación **JWT** (`auth:api`); el `rol_id` viaja en el payload del token.
- Control de acceso por **middleware `CheckRole`** parametrizado con los roles
  permitidos por ruta (ej. `->middleware('checkRole:1')` para Propietario).
- Modelos Eloquent con `protected $table` en **singular**, `public $timestamps = false`
  donde aplica, `protected $primaryKey = 'id'`.
- Frontend consume la API con el composable `useApi.js` (inyecta el token JWT).
- Contador de visitas: endpoint POST `/api/visitas/{pagina}` que hace upsert del
  contador (el ejemplo lo resuelve con `DB::` directo).

---

## 2. Flujo de Trabajo: Captura de Requisitos

### 2.1 Identificar Actores

| Actor | Tipo | Descripción | Responsabilidades |
|-------|------|-------------|-------------------|
| **Propietario** | Humano (rol_id=1) | Administrador absoluto. Control gerencial. | Gestionar personal y roles, definir mesas, estructurar el menú, auditar (reportes + bitácora), configurar permisos. |
| **Vendedor** | Humano (rol_id=2) | Motor operativo del salón. | Registrar clientes, verificar mesas, crear pedidos, cerrar ventas, iniciar cobros, derivar a delivery. |
| **Cliente** | Humano (rol_id=3) | Consumidor final, con rol activo en la plataforma. | Consultar menú, crear pedidos (local/delivery), registrar métodos de pago, pagar (único o cuotas), seguir pedidos/envíos, ver historial y saldos. |
| **Cocinero** | Humano (rol_id=4) | Línea de producción. | Ver órdenes pendientes, marcar inicio de preparación, notificar plato listo. |
| **Repartidor** | Humano (rol_id=5) | **NUEVO.** Delivery propio del café. | Ver envíos asignados, marcar "en camino"/"entregado", registrar entregas fallidas. |
| **Sistema PagoFácil** | Externo no humano | Pasarela de pagos (callback/webhook). | Procesar el QR, validar la transacción y confirmar el pago de forma asíncrona. |

> **Requisito web 2** ("administrador no es un rol"): el Propietario hace de
> administrador. Roles del negocio = Vendedor, Cliente, Cocinero, Repartidor → cumple
> de sobra el mínimo de dos.

### 2.2 Casos de Uso

| ID | Caso de Uso |
|----|-------------|
| CU1 | Gestión de Usuarios |
| CU2 | Gestión de Catálogo y Menú |
| CU3 | Gestión de Pedidos |
| CU4 | Gestión de Cocina y Notificaciones |
| CU5 | Gestión de Infraestructura y Salón (Mesas) |
| CU6 | Gestión de Ventas |
| CU7 | Gestión de Pagos |
| CU8 | Reportes y Estadísticas |

> El **core de 8 CU se mantiene**. **Delivery no es un CU nuevo**: se integra como
> extensión de CU3 (pedido tipo delivery), CU4 (despacho), CU6/CU7 (costo de envío en
> la venta y el pago). Los requisitos web transversales (bitácora, matriz de acceso,
> visitas, temas, búsqueda) son funcionalidades de plataforma, no CU de negocio.

### 2.3 Priorizar Casos de Uso

| ID | Caso de Uso | Actores | Prioridad |
|----|-------------|---------|-----------|
| CU1 | Gestión de Usuarios | Propietario, Vendedor | Alta |
| CU2 | Gestión de Catálogo y Menú | Propietario, Vendedor, Cliente | Alta |
| CU3 | Gestión de Pedidos | Vendedor, Cliente, Cocinero | Alta |
| CU4 | Gestión de Cocina y Notificaciones | Cocinero, Vendedor, Repartidor | Media |
| CU5 | Gestión de Infraestructura y Salón | Propietario, Vendedor | Media |
| CU6 | Gestión de Ventas | Vendedor, Cliente, Propietario | Alta |
| CU7 | Gestión de Pagos | Vendedor, Cliente, PagoFácil | Alta |
| CU8 | Reportes y Estadísticas | Propietario | Baja |

---

## 3. Detalle de los 8 Casos de Uso (web)

> Cada CU describe **acciones de interfaz web**
> (formularios/vistas Vue) que llaman a **endpoints REST** de Laravel, protegidos por
> `auth:api` + `CheckRole`.

### CU1 — Gestión de Usuarios
- **Descripción:** registrar, modificar, listar o dar de baja usuarios (personal o
  clientes) con control de acceso por rol.
- **Actores:** Propietario (personal), Vendedor (clientes), Cliente (auto-registro).
- **Precondición:** usuario autenticado con permiso sobre `usuarios`; el auto-registro
  de cliente es público.
- **Flujo principal:**
  1. El actor abre el formulario (DashboardUsuarios.vue o Register.vue).
  2. Completa datos (nombre, apellido, CI, teléfono, correo, rol, contraseña).
  3. El backend valida (mensajes en español) y unicidad de CI/correo.
  4. Persiste con `password` hasheado (`Hash::make`) y `rol_id`.
  5. Registra en **bitácora** y responde JSON de éxito.
- **Postcondición:** usuario activo, puede loguearse.
- **Excepciones:** CI/correo duplicado, rol inexistente, datos inválidos o permiso
  insuficiente → error en español sin persistir.

### CU2 — Gestión de Catálogo y Menú
- **Descripción:** administrar categorías y productos (CRUD + disponibilidad) y exponer
  el **menú dinámico** desde BD. Incluye la **búsqueda del negocio** (encabezado).
- **Actores:** Propietario (modifica), Vendedor/Cliente (consulta).
- **Precondición:** para modificar, permiso sobre `catalogo`; consulta pública.
- **Flujo principal:**
  1. El Propietario crea/edita categorías y productos (nombre, descripción, precio,
     disponibilidad, categoría, imagen).
  2. `CatalogoController` arma el menú filtrando `disponible=true`.
  3. El cliente navega `Catalogo.vue` y busca por nombre/categoría desde el header.
- **Postcondición:** catálogo actualizado y reflejado en el menú.
- **Excepciones:** rol no autorizado intenta modificar → error de permisos; precio
  negativo/categoría inexistente → validación rechaza.

### CU3 — Gestión de Pedidos (incluye Delivery)
- **Descripción:** crear y seguir órdenes, vinculadas a cliente y vendedor y — según
  `tipo_servicio` — a una **mesa** (local) o a un **delivery** (domicilio).
- **Actores:** Vendedor, Cliente (puede crear su propio delivery), Cocinero.
- **Precondición:** cliente y productos existen. Local → mesa existe; delivery → se
  cargan datos de entrega.
- **Flujo principal:**
  1. El actor arma el pedido (Cart.vue) con productos, cantidades y observación por ítem.
  2. En Checkout define `tipo_servicio`: **local** (mesa) o **delivery** (dirección,
     referencia, teléfono, receptor, costo de envío).
  3. El backend calcula total = subtotales (+ costo_envio si delivery).
  4. Inserta `pedido` + `detalle_pedido`; si delivery, crea `delivery` (estado
     `pendiente`).
  5. Local → mesa pasa a `ocupada`. Pedido nace `pendiente`. Se notifica a cocina.
- **Postcondición:** pedido `pendiente`; mesa ocupada (local) o envío creado (delivery).
- **Excepciones:** producto inexistente, mesa ocupada, datos de entrega incompletos →
  validación rechaza (español).

### CU4 — Gestión de Cocina y Notificaciones (incluye despacho a delivery)
- **Descripción:** controlar la cola de preparación y alertar al salón o al repartidor
  cuando el plato está listo.
- **Actores:** Cocinero, Vendedor, Repartidor.
- **Precondición:** pedido en `pendiente` o `en_preparacion`.
- **Flujo principal:**
  1. El Cocinero ve la cola (DashboardCocina.vue).
  2. Marca `en_preparacion`.
  3. Al terminar, marca `listo`.
  4. El sistema notifica al **Vendedor** (local) o deja el envío disponible/asignado al
     **Repartidor** (delivery).
- **Postcondición:** pedido `listo`; actor de entrega alertado.
- **Excepciones:** pedido inexistente o ya entregado/cancelado → error.

### CU5 — Gestión de Infraestructura y Salón (Mesas)
- **Descripción:** administrar mesas y su estado (libre/ocupada/reservada) en tiempo real.
- **Actores:** Propietario (registro), Vendedor (operación).
- **Precondición:** permiso sobre `mesas`.
- **Flujo principal:**
  1. Registra mesa (número, capacidad) o cambia estado (ocupar/liberar/reservar).
  2. Valida número único y actualiza `mesa`.
  3. Refleja el estado en la vista de salón.
- **Postcondición:** catálogo de mesas actualizado o estado cambiado.
- **Excepciones:** ocupar mesa ya ocupada o número duplicado → cancela con error.

### CU6 — Gestión de Ventas (incluye costo de envío)
- **Descripción:** cierre formal de pedidos en transacciones comerciales (contado o
  crédito).
- **Actores:** Vendedor, Cliente, Propietario.
- **Precondición:** existe un pedido activo.
- **Flujo principal:**
  1. Se cierra el pedido eligiendo tipo de pago.
  2. Backend calcula total = subtotales + `costo_envio`.
  3. Inserta `venta` con `estado_pago='pendiente'`.
  4. Pedido → `entregado` (o `en_camino`/`entregado` en delivery); si local, **libera
     la mesa**.
  5. Si es crédito, dispara el **plan de pagos** (CU7).
- **Postcondición:** venta pendiente de cobro; mesa liberada (local).
- **Excepciones:** pedido inexistente o ya cerrado → error.

### CU7 — Gestión de Pagos (Pagos Electrónicos + Plan de Pagos)
- **Descripción:** recaudar ventas, **registrar métodos de pago por usuario**, procesar
  **pagos únicos** o **planes de pago en cuotas**, e integrarse con PagoFácil para
  confirmación asíncrona (callback).
- **Actores:** Vendedor, Cliente, Sistema PagoFácil.
- **Precondición:** venta `pendiente`. Para QR, callback expuesto.
- **Flujo principal:**
  1. **Registro de método de pago:** el usuario guarda métodos (`metodo_pago`:
     tarjeta/QR/billetera) — solo `ultimos4` + `token_externo`, nunca datos sensibles.
  2. **Pago único:** se genera el cobro (QR PagoFácil o registro manual) por el total.
  3. **Plan de pagos:** para crédito, crea `plan_pago` (total, número de cuotas, monto
     por cuota) y su cronograma de `cuota`s con vencimientos.
  4. El cliente paga; PagoFácil confirma vía **callback** (`PagoController@callback`).
  5. Inserta `pago`, lo asocia a la cuota, actualiza saldo y, si cubre el total, marca
     la venta `pagado`.
  6. Notifica la confirmación.
- **Postcondición:** pago registrado; cuota `pagada`; venta `pagado` si se saldó.
- **Excepciones:** firma inválida, monto que excede la deuda, método inactivo → rechaza.

### CU8 — Reportes y Estadísticas
- **Descripción:** auditoría y análisis gerencial: ventas día/mes, productos más
  vendidos, cuentas por cobrar, uso de mesas, **estadísticas de delivery** y
  **estadísticas de acceso** (de la bitácora: logins, recursos más accedidos). Export a
  PDF con dompdf.
- **Actores:** Propietario.
- **Precondición:** permiso sobre `reportes`.
- **Flujo principal:**
  1. Selecciona reporte (DashboardReportes.vue).
  2. `ReporteController` ejecuta agregaciones sobre PostgreSQL.
  3. Presenta tablas/gráficos; export PDF. Solo lectura.
- **Postcondición:** informe mostrado; no altera la BD.
- **Excepciones:** rol sin permiso → bloqueo + registro en bitácora.

---

## 4. Requisitos Web Transversales (no son CU de negocio)

1. **Diseño y navegación** — todos los elementos vistos en clase (AppLayout, menús, breadcrumbs).
2. **Roles + Menú dinámico** — ≥2 roles del negocio; menú desde BD (CU2).
3. **MVC-MVVM** — Laravel (MVC) + Inertia + Vue (MVVM).
4. **Control de Acceso (Matriz) + Bitácora** — ver nota abajo.
5. **Estilo único + 3 temas + accesibilidad** — un CSS; temas *niños*, *jóvenes/adultos*,
   *Día/Noche según horario del cliente*; accesibilidad (tamaño de letra + contraste).
6. **Validación de entradas** — todos los formularios, mensajes en español (FormRequests).
7. **Contador de visitas por página** — tabla `visitas`, mostrado en el pie de cada página.
8. **Estadísticas del negocio y de acceso** — CU8 + analítica de bitácora.
9. **Búsqueda del negocio** — campo de texto en el encabezado de la página principal.
10. **Pagos electrónicos** — métodos de pago, pagos únicos y plan de pagos (CU7).

> **Nota importante sobre el Requisito 4 (diferencia con el proyecto-ejemplo):**
> el ejemplo controla acceso **solo por middleware `CheckRole` + rol_id** (sin tabla de
> permisos). Tu rúbrica pide explícitamente **Matriz de Acceso** y **Bitácora**, así que
> aquí se mantienen las tablas `recurso` + `permiso` (matriz consultable/configurable) y
> `bitacora`. `CheckRole` se conserva como primera barrera por rol; la matriz se usa para
> el control fino por recurso/acción y para mostrar la matriz en el dashboard.

---

## 5. Modelo de Datos

> Las **9 tablas del core** se conservan. La ampliación web/delivery es **incremental**
> (ver `ampliacion_web_delivery.sql`). En migraciones Laravel: una migración por tabla.

### 5.1 Tablas del Core (existentes)

| Tabla | Notas para la web |
|-------|-------------------|
| `rol` | + rol **Repartidor** (5°) |
| `usuario` | + `password` (hash), `activo`, `ultimo_acceso`; implements JWTSubject; `rol_id` al payload |
| `categoria` | |
| `producto` | menú dinámico; imagen en `public/images/productos/` |
| `mesa` | estado ∈ {libre, ocupada, reservada} |
| `pedido` | + `tipo_servicio` ∈ {local, delivery}; estado ∈ {pendiente, en_preparacion, listo, entregado, cancelado} |
| `detalle_pedido` | observación por ítem |
| `venta` | + `costo_envio`; tipo ∈ {contado, credito}; estado_pago ∈ {pendiente, pagado} |
| `pago` | + `metodo_pago_id`(FK), `referencia_externa` |

### 5.2 Tablas Nuevas

| Tabla | Propósito |
|-------|-----------|
| `delivery` | Envío a domicilio (datos de entrega directos): direccion, referencia, lat/long, telefono_contacto, nombre_receptor, costo_envio, estado, fechas, pedido_id, repartidor_id |
| `recurso` | Módulos navegables (matriz de acceso) |
| `permiso` | Matriz de acceso (rol × recurso): ver/crear/editar/eliminar |
| `bitacora` | Auditoría: login_ok/fallido/logout/acceso_recurso/accion, ip, user_agent, fecha |
| `visitas` | Contador por página (`pagina` UNIQUE, `contador`) — nombre alineado al ejemplo |
| `metodo_pago` | Métodos por usuario (PCI-safe: ultimos4 + token_externo) |
| `plan_pago` | Cabecera de crédito en cuotas |
| `cuota` | Cronograma de cuotas |

### 5.3 Máquinas de estado (reglas de negocio)
- **Pedido:** `pendiente` → `en_preparacion` → `listo` → `entregado` (o `cancelado`).
- **Delivery:** `pendiente` → `asignado` → `en_camino` → `entregado` (o `fallido`/`cancelado`).
- **Mesa:** `libre` ↔ `ocupada` / `reservada`.
- **Venta.estado_pago:** `pendiente` → `pagado`.
- **Plan de pago:** `activo` → `completado` (o `en_mora`/`cancelado`).
- **Cuota:** `pendiente` → `pagada` (o `vencida`).

---

## 6. Arquitectura MVC-MVVM (tres capas)

```
┌──────────────────────────────────────────────────────────┐
│ PRESENTACIÓN (MVVM)  — resources/js                      │
│   Vue Pages + AppLayout  ←→  Inertia  ←→  rutas web        │
│   useApi.js (token JWT) → consume api.php                  │
│   Temas CSS, accesibilidad, búsqueda (header),            │
│   contador de visitas (footer)                            │
└──────────────────────────────────────────────────────────┘
                       │ Inertia (props) / fetch JSON
┌──────────────────────────────────────────────────────────┐
│ NEGOCIO (MVC - Laravel)  — app/Http, app/Providers       │
│   Controllers REST → (Services) → Models                  │
│   Middleware: auth:api (JWT), CheckRole, RegistrarBitacora,│
│               ContadorVisitas, HandleInertiaRequests       │
│   FormRequests (validación, mensajes ES)                  │
│   PagoController ↔ PagoFácil + callback                    │
└──────────────────────────────────────────────────────────┘
                       │ Eloquent ORM
┌──────────────────────────────────────────────────────────┐
│ DATOS  — PostgreSQL (17 tablas: 9 core + 8 ampliación)   │
└──────────────────────────────────────────────────────────┘
```

---

## 7. Notas de Implementación para Claude Code

- **Rutas:** `web.php` solo `Inertia::render`. Lógica en `api.php` (públicas →
  `auth:api` → `CheckRole:rol`).
- **Auth JWT:** `Usuario implements JWTSubject`, `getJWTCustomClaims()` retorna
  `['rol_id' => ...]`. Login registra `login_ok`/`login_fallido` en bitácora.
- **Matriz de acceso:** `CheckRole` como primer filtro por rol; consulta a `permiso`
  para control fino por recurso/acción; el Propietario administra la matriz desde el
  dashboard.
- **Bitácora:** middleware `RegistrarBitacora` registra accesos a recursos y acciones
  (con ip + user_agent) para sacar "recursos más accedidos".
- **Contador de visitas:** endpoint POST `/api/visitas/{pagina}` (upsert) + valor
  compartido al footer vía Inertia shared props o fetch desde AppLayout.
- **Validación:** FormRequests con `messages()` en español en TODOS los formularios.
- **Temas/accesibilidad:** `app.css` con CSS custom properties; selector de tema
  (niños / jóvenes-adultos / día-noche) persistido por usuario o en localStorage; modo
  Día/Noche automático según hora del cliente (JS) con override manual; controles de
  tamaño de letra y contraste.
- **Búsqueda:** input en el header de AppLayout que consulta `CatalogoController`
  (productos + categorías).
- **Pagos:** implementar la integración con PagoFácil en `PagoController`
  (generarQR + callback + consultarEstado). **Nunca** guardar PAN: solo `ultimos4` +
  `token_externo`. El `costo_envio` se suma al total de la venta y entra al flujo de
  cuotas normal.
- **Delivery:** el Repartidor (rol_id=5) ve/actualiza solo sus envíos asignados.
- **Reportes:** dompdf para export PDF (ya está en el stack del ejemplo).
- **Seguridad:** credenciales en `.env`, nunca en código.

---

## 8. Qué se obtendrá por Ingeniería Inversa (diagramas)

No se describen aquí en detalle gráfico; se generarán a partir del código:
- Diagramas de **Colaboración** (CU1–CU8)
- Diagramas de **Secuencia** (CU1–CU8)
- Diagrama de **Clases** (modelos Eloquent + relaciones)
- Diagrama de **Despliegue** (servidor web + app Laravel + PostgreSQL + callback)
- Diagrama de **Componentes/Paquetes** (subsistemas)
- Diseño **procedimental** de flujos complejos (pago con cuotas, callback, despacho delivery)
