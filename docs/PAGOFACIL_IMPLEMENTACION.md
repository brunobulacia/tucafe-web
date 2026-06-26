# PagoFácil — Implementación en Tu Café (modo real y simulado)

Cómo está integrado PagoFácil en este proyecto y cómo operarlo. El contrato de la pasarela
está en [INTEGRACION_QR_PAGOFACIL.md](INTEGRACION_QR_PAGOFACIL.md).

> **Integración usada: MasterQR API v2** (`https://masterqr.pagofacil.com.bo/api/services/v2`).
> Es la que usa el proyecto Java de referencia (credenciales `TokenService` + `TokenSecret`
> + `paymentMethodId`). **No** se usa el "CheckOut / Botón de Pago" (ese usa `CommerceID`).

## Archivos clave

| Archivo | Rol |
|---------|-----|
| `app/Services/PagoFacilService.php` | login, generate-qr, query-transaction, modo simulado |
| `app/Http/Controllers/PagoController.php` | cobro, cuotas, callback, verificar, simular |
| `config/pagofacil.php` | config (lee `.env`) |
| `app/Console/Commands/PagoFacilMetodos.php` | `php artisan pagofacil:metodos` |
| `resources/js/Pages/MisPagos.vue` | modal QR + botones "Verificar pago" / "Simular" |

## Endpoints de PagoFácil mapeados

| PagoFácil (v2) | Dónde |
|----------------|-------|
| `POST /login` (creds en **headers** `tcTokenService`/`tcTokenSecret`, body vacío) | `PagoFacilService::token()` |
| `POST /list-enabled-services` | comando `pagofacil:metodos` |
| `POST /generate-qr` (Bearer; lee `values.qrImage` ó `values.qrBase64`) | `PagoFacilService::generarQr()` |
| `POST /query-transaction` (por `companyTransactionId`) | `PagoFacilService::consultarTransaccion()` |
| Callback (recibe `PedidoID`+`Estado`) | `PagoController::callback()` → responde `{error:0,status:1,values:true}` |

**Clave:** el `paymentNumber` que enviamos = `"{ventaId}-{pagoId}-{monto}"` se guarda en
`pago.referencia_externa` y vuelve como `PedidoID` en el callback → así se identifica el pago.
Estados: `1`=pendiente, `2`=pagado, `3`=revertido, `4`=anulado.

## Modo simulado vs. real

El servicio decide por `config('pagofacil.simulado')`, que es `true` **cuando
`PAGOFACIL_TOKEN_SERVICE` está vacío**.

- **Simulado** (sin credenciales): genera un QR placeholder; se confirma con el botón
  **"Simular pago confirmado"** (`POST /pagos/{pago}/simular-confirmacion`).
- **Real** (con credenciales): genera el QR real de PagoFácil; se confirma por **callback**
  o con el botón **"Verificar pago"** (`POST /pagos/{pago}/verificar` → query-transaction).

## Activar el modo REAL

En `.env` (nunca en código; ya está en `.gitignore`):

```env
PAGOFACIL_BASE_URL=https://masterqr.pagofacil.com.bo/api/services/v2
PAGOFACIL_TOKEN_SERVICE=<tcTokenService que da PagoFácil/docente>
PAGOFACIL_TOKEN_SECRET=<tcTokenSecret que da PagoFácil/docente>
PAGOFACIL_PAYMENT_METHOD=34          # ver comando abajo
PAGOFACIL_CALLBACK_URL=https://<tu-tunel-publico>/api/pagos/callback
```

`TokenService` y `TokenSecret` **los entrega PagoFácil** (no se generan). El
`paymentMethodId` lo obtenés vos:

```bash
php artisan config:clear
php artisan pagofacil:metodos      # lista los paymentMethodId habilitados
```

Tras editar `.env`: **`php artisan config:clear`**.

> Para volver a simulado: vaciar `PAGOFACIL_TOKEN_SERVICE` + `php artisan config:clear`.

## Callback público (ngrok)

PagoFácil **no puede llamar a `127.0.0.1`** (rechaza con *"Invalid Url Callback"*). Para
que el callback automático llegue a la app web hay que exponer el puerto 8000:

```bash
ngrok http 8000
# poné la URL pública en .env y limpiá config:
PAGOFACIL_CALLBACK_URL=https://<algo>.ngrok-free.dev/api/pagos/callback
php artisan config:clear
```

> El callback es **público y sin CSRF** (`POST /api/pagos/callback`). Para producción
> conviene endurecerlo (validar contra query-transaction o IP allowlist).

## Sin túnel: botón "Verificar pago"

Para demo local sin exponer nada: el cliente escanea y paga, y en el modal toca
**"Verificar pago"**. Eso llama a `query-transaction`; si PagoFácil responde
`paymentStatus = 2`, la venta se marca `pagado`. Es lo más práctico en local.

## Flujo de prueba (modo real)

1. Cargar credenciales en `.env` + `php artisan config:clear`.
2. `php artisan pagofacil:metodos` → confirmar `paymentMethodId`.
3. En la app: Cliente → arma pedido → Vendedor cierra venta (contado) → Cliente en
   **Mis pagos** → **Pagar con QR**.
4. Aparece el **QR real** (con monto y vencimiento). Escanear con la app bancaria (sandbox).
5. Confirmar con **"Verificar pago"** (o esperar el callback si hay túnel) →
   venta `pagado`. ✅

## Verificado en vivo (sandbox grupo17 / Tecnoweb)

- `login` (headers) → accessToken ✅
- `paymentMethodId = 34` ("QR ATC", BOB, máx 70000) ✅
- `generate-qr` → QR PNG real escaneable (p.ej. "5.00 BOB · Vence …") ✅
- `query-transaction` → `paymentStatus = 1` (pendiente) ✅
- callback con `Estado = 2` → venta `pagado` ✅
