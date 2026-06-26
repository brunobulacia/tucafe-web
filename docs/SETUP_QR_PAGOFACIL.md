# Setup del proyecto + QR PagoFácil (para clonar el repo)

Guía **plug-and-play** para levantar Tu Café localmente con el pago por QR funcionando,
**sin depender del túnel de nadie**. Pensada para un compañero que clona desde GitHub.

> Las credenciales de PagoFácil (`TOKEN_SERVICE` y `TOKEN_SECRET`) **te las pasa el dueño
> del proyecto por privado** — NO están en el repo.

---

## 0. Requisitos

- **PHP 8.4** (con extensiones `pdo_pgsql`, `pgsql`, `mbstring`, `gd`)
- **Composer 2**
- **Node 20+** y **npm**
- **PostgreSQL 14+** corriendo localmente

Verificá: `php -v` · `composer -V` · `node -v` · `psql --version`

---

## 1. Clonar e instalar

```bash
git clone <URL-del-repo> tucafe-web
cd tucafe-web

composer install
npm install
```

## 2. Variables de entorno

```bash
cp .env.example .env
php artisan key:generate
php artisan jwt:secret --force
```

Editá `.env` y ajustá la **base de datos** a tu PostgreSQL local:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=tucafe_db
DB_USERNAME=postgres      # tu usuario de postgres
DB_PASSWORD=              # tu contraseña (vacío si usás trust)
```

Pegá las **credenciales de PagoFácil** que te pasó el dueño:

```env
PAGOFACIL_TOKEN_SERVICE=<el que te pasaron>
PAGOFACIL_TOKEN_SECRET=<el que te pasaron>
PAGOFACIL_PAYMENT_METHOD=34
```

> `APP_URL`, `PAGOFACIL_BASE_URL` y `PAGOFACIL_CALLBACK_URL` ya vienen listos en
> `.env.example`. **No toques el callback** (queda en una URL pública dummy: alcanza para
> generar el QR y confirmar con "Verificar pago"). Ver §5 si querés callback automático.

## 3. Base de datos

```bash
createdb tucafe_db          # o: psql -c "CREATE DATABASE tucafe_db;"
php artisan migrate:fresh --seed
```

Esto crea las tablas y los datos demo (usuarios, catálogo, mesas).

## 4. Correr la app

```bash
npm run start               # Vite (build --watch) + php artisan serve
```

Abrí **http://127.0.0.1:8000**. Login: `cliente@tucafe.bo` / `password`
(todos los usuarios demo usan `password`).

> No uses `npm run dev` (la carpeta tiene `#` y rompe el dev server de Vite). Ver `CLAUDE.md`.

---

## 5. Pago por QR — dos modos

El `paymentMethodId` lo confirmás con:
```bash
php artisan config:clear
php artisan pagofacil:metodos     # imprime los paymentMethodId habilitados (suele ser 34)
```

### Modo A — SIN túnel (recomendado, plug-and-play) ✅

No tenés que correr ngrok. Con el `.env` ya configurado (callback dummy + credenciales):

1. Cliente arma pedido → Vendedor cierra venta → **Mis pagos → Pagar con QR**.
2. Se genera el **QR real** de PagoFácil. Escaneás y pagás con tu app bancaria.
3. Tocás **"Verificar pago"** → consulta el estado a PagoFácil y confirma. ✅

> La confirmación usa `query-transaction` (consulta directa a PagoFácil), que **no necesita
> que PagoFácil te llame**. Por eso funciona 100% local, sin túnel.

### Modo B — Callback automático (opcional, con ngrok)

Si querés que el pago se confirme **solo** (sin tocar "Verificar pago"), necesitás exponer
tu puerto 8000 para que PagoFácil te llame:

1. Instalá **ngrok** y autenticá tu cuenta (gratis): `ngrok config add-authtoken <tu-token>`
2. En otra terminal: `ngrok http 8000`
3. Copiá la URL `https://...ngrok-free.dev` que te muestra y poné en `.env`:
   ```env
   PAGOFACIL_CALLBACK_URL=https://<tu-ngrok>.ngrok-free.dev/api/pagos/callback
   ```
4. `php artisan config:clear`
5. Generá un **QR nuevo** (la URL del callback se graba al generar el QR). Al pagar, el
   modal se cierra solo. 🎉

> ⚠️ ngrok free te da una **URL distinta cada vez** que lo abrís → actualizá el `.env` y
> `php artisan config:clear` cada sesión. Mientras el túnel esté cerrado, el callback no
> llega: usá "Verificar pago" (Modo A).
>
> Cada integrante corre **su propio** ngrok; nadie depende del túnel de otro.

---

## 6. Modo simulado (sin credenciales)

Si **no** cargás `PAGOFACIL_TOKEN_SERVICE`, el sistema corre en **modo simulado**: genera
un QR de demostración y se confirma con el botón **"Simular pago confirmado"**. Útil para
probar el flujo sin tocar PagoFácil.

---

## 7. Probar con centavos (no gastar dinero real)

Los QR cobran **dinero real**. Para probar pagando poco, bajá el precio de un producto a
`0.10` desde el panel de **Catálogo** (Propietario) o en la BD, y pagá ese producto
(cobra Bs 0.10). El mínimo que acepta PagoFácil es 0.10.

---

## 8. Problemas comunes

| Síntoma | Causa / solución |
|---------|------------------|
| Pantalla blanca | Borrá `public/hot` (`rm -f public/hot`) y reabrí. No uses `npm run dev`. |
| "Invalid Url Callback" al generar QR | El callback es `localhost`/IP. Dejá la URL dummy de `.env.example` o poné tu ngrok. |
| `ERR_NGROK_3004` en el callback | Servidor PHP saturado. Ya viene `PHP_CLI_SERVER_WORKERS=10` en `.env.example`. |
| "Verificar pago" dice que no figura pagado | Esperá unos segundos tras pagar y reintentá; PagoFácil tarda en reflejarlo. |
| Imágenes de productos no cargan | Setear `APP_URL` correcto y `php artisan config:clear`. |
| `pagofacil:metodos` falla | Revisá `TOKEN_SERVICE`/`TOKEN_SECRET` y `php artisan config:clear`. |

---

## Resumen ultra-rápido (TL;DR)

```bash
git clone <repo> tucafe-web && cd tucafe-web
composer install && npm install
cp .env.example .env
php artisan key:generate && php artisan jwt:secret --force
# editar .env: DB + PAGOFACIL_TOKEN_SERVICE/SECRET
createdb tucafe_db
php artisan migrate:fresh --seed
npm run start
# http://127.0.0.1:8000  → Mis pagos → Pagar con QR → Verificar pago
```
