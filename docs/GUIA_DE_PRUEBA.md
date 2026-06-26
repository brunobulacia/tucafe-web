# Guía de prueba end-to-end — Tu Café · Cotoca

Recorrido completo **desde que el cliente pide hasta que paga con QR**, indicando con qué
usuario iniciar sesión en cada paso. Para cambiar de actor: **cerrar sesión** (botón
"Salir" arriba a la derecha) y entrar con el siguiente.

- App: **http://127.0.0.1:8000** · Login: **/login**
- Si la web no carga, el servidor está apagado: correr `npm run start` en la carpeta del
  proyecto.

---

## Credenciales (todos los actores)

Contraseña de **todos**: `password`

| Rol | Correo | ¿Se auto-registra? |
|-----|--------|--------------------|
| **Propietario** (admin total) | `propietario@tucafe.bo` | No |
| **Vendedor** | `vendedor@tucafe.bo` | No |
| **Cocinero** | `cocinero@tucafe.bo` | No |
| **Repartidor** | `repartidor@tucafe.bo` | No |
| **Cliente** | `cliente@tucafe.bo` | Sí (`/registro` es público) |

> Solo el **Cliente** puede crearse cuenta solo. El personal lo da de alta el Propietario
> en *Mi cuenta → Usuarios*.

---

## Flujo completo (pedido DELIVERY + pago con QR)

### Paso 1 — CLIENTE: arma y envía el pedido
1. Entrá como **`cliente@tucafe.bo`**.
2. Andá a **Menú** (`/catalogo`).
3. Tocá **Agregar** en uno o más productos (aparece el contador `−  1  +`). El carrito del
   header muestra la cantidad.
4. Abrí el **carrito** (icono del header o `/carrito`) → **Continuar al pago**.
5. En **Checkout**, elegí **Delivery** y completá dirección, teléfono y receptor.
6. **Confirmar pedido**.
   - ✅ El pedido **ya quedó guardado en la BD** con estado **`pendiente`**.
   - Lo ves en **Mis pedidos** (`/mis-pedidos`).
7. **Cerrá sesión.**

### Paso 2 — COCINERO: prepara
1. Entrá como **`cocinero@tucafe.bo`**.
2. Andá a **Mi cuenta → Cocina** (`/dashboard/cocina`).
3. En el pedido: **Iniciar preparación** → estado pasa a **`en_preparacion`**.
4. **Marcar listo** → estado **`listo`** (en delivery: "Disponible para el repartidor").
5. **Cerrá sesión.**

### Paso 3 — REPARTIDOR: entrega
1. Entrá como **`repartidor@tucafe.bo`**.
2. Andá a **Mi cuenta → Delivery** (`/dashboard/delivery`).
3. **Tomar** el envío (solo se puede si el pedido está `listo`) → `asignado`.
4. **En camino** → `en_camino`.
5. **Entregado** → el **pedido pasa a `entregado`**.
6. **Cerrá sesión.**

### Paso 4 — VENDEDOR (o PROPIETARIO): cierra la venta (cobro)
1. Entrá como **`vendedor@tucafe.bo`**.
2. Andá a **Mi cuenta → Pedidos** (`/dashboard/pedidos`).
3. En el pedido, **cerrá la venta** eligiendo **Contado** (para pago QR único).
   - ✅ Se crea la **venta** con `estado_pago = pendiente`.
   - *(Si elegís **Crédito**, se genera un plan de **2 cuotas del 50%** — ver variación abajo.)*
4. **Cerrá sesión.**

### Paso 5 — CLIENTE: paga con QR
1. Entrá de nuevo como **`cliente@tucafe.bo`**.
2. Andá a **Mis pagos** (`/mis-pagos`).
3. Vas a ver la **venta pendiente**. Tocá **Pagar con QR** → se abre el **modal con el QR**.

El botón de confirmar depende del modo (lo define `.env`, ver
[PAGOFACIL_IMPLEMENTACION.md](PAGOFACIL_IMPLEMENTACION.md)):

**Modo SIMULADO** (sin credenciales — QR de demostración):
- 4s. El QR es un placeholder.
- 5s. Tocá **"Simular pago confirmado"** → venta `pagado`. 🎉

**Modo REAL** (con credenciales PagoFácil — QR de verdad):
- 4r. Aparece el **QR real** (con monto y fecha de vencimiento, p.ej. "5.00 BOB · Vence …").
- 5r. **Escaneá el QR** con tu app bancaria (sandbox de PagoFácil) y completá el pago.
- 6r. Tocá **"Verificar pago"** (consulta el estado a PagoFácil) → si figura pagado,
  la venta pasa a **`pagado`**. 🎉
  - *Alternativa:* si tenés un túnel público al puerto 8000 (ngrok), PagoFácil llama al
    **callback** y la venta se confirma sola, sin tocar nada.

**Fin del flujo.**

> **¿En qué modo estoy?** En el modal: si dice "Modo demostración" → simulado; si muestra
> el botón **"Verificar pago"** y un QR con monto/vencimiento → real. Para activar el real,
> cargá las credenciales en `.env` (ver doc de implementación).

---

## Variación A — Pedido LOCAL (en mesa)

Cambia respecto al delivery:
- **Paso 1:** en Checkout elegí **En el local (mesa)** y seleccioná una mesa libre. Al
  confirmar, la **mesa pasa a `ocupada`**.
- **Paso 3 (repartidor): NO aplica** — en local no hay envío.
- **Paso 4 (cerrar venta):** al cerrar la venta, el **pedido pasa a `entregado` y se
  libera la mesa** automáticamente.
- **Paso 5:** igual, el cliente paga con QR desde *Mis pagos*.

## Variación B — Pago a CRÉDITO (2 cuotas del 50%)

- En el **Paso 4**, el vendedor cierra la venta como **Crédito**.
- En el **Paso 5**, el cliente en *Mis pagos* toca **"Pagar a crédito (2 cuotas del 50%)"**
  → se crea el plan. Luego paga **cada cuota con QR** (Pagar con QR → confirmar según el
  modo: "Simular" o "Verificar pago").
- Cuando se pagan las 2 cuotas, la venta queda **`pagado`**.

## Probar el QR REAL (modo PagoFácil)

Para que el QR sea real (no demo), antes de probar:
1. En `.env`: cargá `PAGOFACIL_TOKEN_SERVICE`, `PAGOFACIL_TOKEN_SECRET` y
   `PAGOFACIL_PAYMENT_METHOD` (ver [PAGOFACIL_IMPLEMENTACION.md](PAGOFACIL_IMPLEMENTACION.md)).
2. `php artisan config:clear`
3. (Opcional) `php artisan pagofacil:metodos` para confirmar el `paymentMethodId`.
4. Seguí el flujo normal: en el **Paso 5** vas a ver el **QR real**; lo escaneás, pagás en
   la app bancaria sandbox y tocás **"Verificar pago"**.

Sin credenciales, el QR es de demostración y se confirma con "Simular pago confirmado".

---

## Máquinas de estado (referencia)

- **Pedido:** `pendiente → en_preparacion → listo → entregado` (o `cancelado`)
- **Delivery:** `pendiente → asignado → en_camino → entregado` (o `fallido`/`cancelado`)
- **Mesa:** `libre ↔ ocupada` / `reservada`
- **Venta.estado_pago:** `pendiente → pagado`
- **Plan de pago:** `activo → completado`
- **Cuota:** `pendiente → pagada`

## Quién hace qué (resumen)

| Paso | Actor | Dónde |
|------|-------|-------|
| Crear pedido | Cliente (o Vendedor) | `/catalogo` → `/carrito` → `/checkout` |
| Preparar | Cocinero | `/dashboard/cocina` |
| Entregar (solo delivery) | Repartidor | `/dashboard/delivery` |
| Cerrar venta / cobro | Vendedor / Propietario | `/dashboard/pedidos` |
| Pagar (QR / cuotas) | Cliente | `/mis-pagos` |

> Nota: el **pedido se guarda al crearlo** (no cuando el vendedor lo "toma"). El vendedor
> interviene en el **cobro** (cerrar venta), no en el guardado del pedido.
