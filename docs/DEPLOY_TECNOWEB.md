# Despliegue en Tecnoweb (Fedora + Apache) — Tu Café · Cotoca

Guía de despliegue de **Tu Café** (Laravel 12 + Inertia 2 + Vue 3 + JWT + PostgreSQL + PagoFácil)
en el servidor de la materia **INF513** (`tecnoweb.org.bo`), sirviendo la app en la subcarpeta
`https://www.tecnoweb.org.bo/inf513/grupo17sa`.

El servidor es **Fedora con Apache**, **sin acceso sudo**, y expone tu `HOME`
(`/home/grupo17sa`) en la URL mediante este Alias (ya configurado por el docente, no lo tocamos):

```apache
Alias /inf513/grupo17sa  /home/grupo17sa
<Directory /home/grupo17sa>
    Options Indexes FollowSymLinks MultiViews
    AllowOverride All
    Require all granted
</Directory>
```

Esa combinación (`AllowOverride All` + `FollowSymLinks`) es la que hace posible todo lo de abajo.

---

## ✅ RESUELTO — Zona horaria (el frontend convierte)

Los timestamps se mostraban en **UTC** (4 h adelantado respecto a Bolivia, UTC−4).

**Decisión:** el backend **se queda en UTC** (guarda y serializa hora del servidor) y el
**frontend convierte al mostrar** con `fechaLocal()` en `resources/js/constants.js`
(parsea el string como UTC y lo formatea en `America/La_Paz`, formato `dd/mm/aaaa, HH:mm`).
Aplicado en: DashboardVentas, DashboardBitacora, MisPedidos, DashboardCocina y MisPagos.
El PDF de reportes convierte su hora "generado" en `ReporteController` (se renderiza en servidor).

**Requiere `npm run build`** (es código de frontend).

Reglas para que siga funcionando:
- **NO setear `APP_TIMEZONE` ni tocar `'timezone'` en `config/app.php`** (está fijo en `'UTC'`
  y así debe quedar). Si el backend pasara a serializar hora local, el frontend restaría
  4 h otra vez y todo saldría **atrasado** (doble ajuste).
- Las fechas sin hora (ej. vencimiento de cuotas `YYYY-MM-DD`) se reformatean sin convertir
  (no hay hora que desplazar).
- El vencimiento del QR de PagoFácil viene de PagoFácil, no de nuestro servidor: no se ve afectado.
- **Verificar:** crear un pedido de prueba y confirmar que la hora coincide con la hora local.

---

## 0. Requisitos (ya presentes en el servidor)

- PHP 8.4 · Composer 2 · Node 22 · PostgreSQL 18
- Base de datos asignada por el docente: **`db_grupo17sa`** (usuario `grupo17sa`)
- Credenciales de PagoFácil (`TOKEN_SERVICE` / `TOKEN_SECRET`) — las pasa el dueño del proyecto,
  NO están en el repo.

---

## 1. Clonar e instalar

```bash
cd /home/grupo17sa
git clone https://github.com/brunobulacia/tucafe-web.git
cd tucafe-web

composer install --optimize-autoloader --no-dev
npm install
```

---

## 2. Configurar el `.env`

```bash
cp .env.example .env
php artisan key:generate
php artisan jwt:secret --force
vim .env
```

Valores clave para el servidor (distintos a los de local):

```env
APP_ENV=production
APP_DEBUG=false
# NO setear APP_TIMEZONE: el backend queda en UTC y el frontend convierte (ver sección Zona horaria)
APP_URL=https://www.tecnoweb.org.bo/inf513/grupo17sa
ASSET_URL=https://www.tecnoweb.org.bo/inf513/grupo17sa

# --- Base de datos (LOCAL al servidor, no el dominio público) ---
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=db_grupo17sa
DB_USERNAME=grupo17sa
DB_PASSWORD=<la que asignó el docente>

# --- Cache y sesiones en la BD (NO en archivos, ver §7) ---
CACHE_STORE=database
SESSION_DRIVER=database

# --- PagoFácil (modo real) ---
PAGOFACIL_BASE_URL=https://masterqr.pagofacil.com.bo/api/services/v2
PAGOFACIL_TOKEN_SERVICE=<lo pasa el dueño>
PAGOFACIL_TOKEN_SECRET=<lo pasa el dueño>
PAGOFACIL_PAYMENT_METHOD=34
# --- Callback: el DOMINIO REAL del servidor (NO ngrok, NO localhost) ---
PAGOFACIL_CALLBACK_URL=https://www.tecnoweb.org.bo/inf513/grupo17sa/api/pagos/callback

# --- Base path para el cliente HTTP del frontend (ver §5) ---
VITE_API_BASE_URL=https://www.tecnoweb.org.bo/inf513/grupo17sa/api
```

> **Errores frecuentes en el `.env` heredados de local:**
> - `DB_HOST` apuntando al dominio → "Connection refused". Debe ser `127.0.0.1`.
> - `PAGOFACIL_CALLBACK_URL` apuntando a un túnel ngrok viejo → el pago no se confirma solo.
>   En el servidor NO se usa ngrok: el callback va al dominio público real.

---

## 3. Base de datos

```bash
# Conexión: probar antes de migrar
psql -h 127.0.0.1 -U grupo17sa -d db_grupo17sa   # debe conectar

php artisan migrate --seed
```

---

## 4. Compilar el frontend (Vite)

Como la app vive en subcarpeta, Vite debe generar los assets con el `base` correcto.

En `vite.config.js`, dentro de `defineConfig({ ... })`, al mismo nivel que `plugins`:

```js
export default defineConfig({
    base: '/inf513/grupo17sa/build/',   // <-- imprescindible para la subcarpeta
    plugins: [ /* ... */ ],
    // ...
});
```

> Ojo: hay OTRO `base: null` dentro de `vue({ template: { transformAssetUrls } })`.
> Ese es de Vue y **no se toca**. Solo se agrega el `base` de nivel superior.

Compilar (en el servidor se usa `build`, NUNCA `npm run dev` ni `npm run start`):

```bash
npm run build
```

---

## 5. Cliente HTTP del frontend (axios) — prefijo de la subcarpeta

Las llamadas `/api/...` iban a la raíz del dominio y daban 404. Se resuelve leyendo la base
desde el `.env` de Vite.

En `resources/js/composables/useApi.js`:

```js
const api = axios.create({
    baseURL: import.meta.env.VITE_API_BASE_URL || '/api',
    headers: { Accept: 'application/json' },
});
```

Con `VITE_API_BASE_URL` en el `.env` (§2), las peticiones van a
`.../inf513/grupo17sa/api/...`. **Requiere `npm run build`** porque las `VITE_*` se hornean en el build.

---

## 6. Navegación de Inertia bajo subcarpeta (links y recarga F5)

Los componentes usan `<Link href="/catalogo">` (rutas absolutas). Sin ajuste, Inertia navega a
la raíz del dominio (`tecnoweb.org.bo/catalogo`) y al recargar (F5) da "Not Found".

Solución: interceptar las visitas de Inertia y prefijarlas. En `resources/js/app.js`:

```js
import { createInertiaApp, router } from '@inertiajs/vue3';

const BASE = '/inf513/grupo17sa';

// Prefija toda visita de Inertia con rutas absolutas.
router.on('before', (event) => {
    const visit = event.detail.visit;
    let url = visit.url;
    if (typeof url === 'string') {
        if (url.startsWith('/') && !url.startsWith(BASE)) {
            visit.url = BASE + url;
        }
    } else if (url instanceof URL) {
        if (url.pathname.startsWith('/') && !url.pathname.startsWith(BASE)) {
            url.pathname = BASE + url.pathname;
        }
    }
});
```

Esto arregla tanto la navegación como la recarga (porque Inertia deja la URL con prefijo en el
history, y al recargar el navegador pide la URL correcta).

> Se probaron antes `<base href>` en el Blade y otros hooks: **no funcionaron** de forma
> consistente con Inertia 2. El interceptor `router.on('before')` es el que sí.
> **Requiere `npm run build`.**

---

## 7. Cache y sesiones en la base de datos (evita choque de permisos)

En el servidor, Apache corre como el usuario `apache`, distinto a `grupo17sa`. Cuando la app
escribe cache/sesiones en `storage/framework/`, los archivos quedan con dueños mezclados
(`apache` vs `grupo17sa`) y fallan con "Permission denied" — lo que rompía, entre otras cosas,
el **login a PagoFácil** (cachea el token) y por lo tanto la generación del QR.

Solución: mover cache y sesiones a PostgreSQL (§2 ya lo pone en el `.env`), y crear las tablas:

```bash
php artisan cache:table
php artisan session:table
php artisan migrate
php artisan config:clear
```

> Esto elimina de raíz los errores de permisos en `storage/framework/`.

---

## 8. Estructura de servido: exponer `public/` vía symlinks

El Alias sirve `/home/grupo17sa`, pero Laravel debe servirse desde su carpeta `public/`
(por seguridad: `.env`, `vendor/`, etc. no deben ser accesibles por web).

Como no hay sudo para editar el vhost, se exponen las piezas de `public/` en el HOME mediante
**symlinks** (Apache tiene `FollowSymLinks`):

```bash
cd /home/grupo17sa

# .htaccess de Laravel (reemplaza cualquier .htaccess previo del home)
rm -f .htaccess
ln -s tucafe-web/public/.htaccess .htaccess

# front controller y assets públicos
ln -s tucafe-web/public/index.php     index.php
ln -s tucafe-web/public/build         build
ln -s tucafe-web/public/images        images
ln -s tucafe-web/public/favicon.ico   favicon.ico
ln -s tucafe-web/public/favicon.svg   favicon.svg
ln -s tucafe-web/public/favicon-32.png favicon-32.png

# verificar
ls -la /home/grupo17sa/ | grep '\->'
```

Con esto la app vive en `/inf513/grupo17sa/` como raíz limpia (sin `/tucafe-web/public` en la URL),
que es lo que hace que la recarga F5 funcione sin parches.

---

## 9. `.htaccess` de Laravel — RewriteBase de la subcarpeta

Como `public/.htaccess` ahora se sirve desde el HOME, su `RewriteBase` debe ser la subcarpeta.
En `tucafe-web/public/.htaccess`, dentro del bloque `mod_rewrite`, justo bajo `RewriteEngine On`:

```apache
    RewriteBase /inf513/grupo17sa/
```

(El resto del `.htaccess` estándar de Laravel queda igual.)

> El `index.php` NO necesita parches de `REQUEST_URI`: con esta estructura la app está en la raíz
> de su Alias y Laravel resuelve las rutas normalmente.

---

## 10. Favicon bajo subcarpeta

En `resources/views/app.blade.php`, las rutas absolutas de favicon dan 404 en subcarpeta.
Usar el helper `asset()` (que respeta `ASSET_URL`):

```blade
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
<link rel="apple-touch-icon" href="{{ asset('favicon-32.png') }}">
```

Luego `php artisan view:clear`. (Requiere el symlink `favicon-32.png` del §8.)

---

## 11. Permisos de escritura

La app guarda imágenes de producto en `public/images/productos/` y necesita que Apache escriba ahí:

```bash
cd /home/grupo17sa/tucafe-web
mkdir -p public/images/productos
chmod -R 777 public/images
chmod -R 777 storage bootstrap/cache
```

> El `777` es aceptable en este entorno académico compartido donde no se controla el usuario de
> Apache. Si un `chmod` falla con "Operación no permitida", es porque el archivo lo creó `apache`
> en una sesión previa: se puede ignorar o borrar el archivo (los de cache se regeneran).

---

## 12. Caches de producción y verificación final

```bash
cd /home/grupo17sa/tucafe-web
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Abrir `https://www.tecnoweb.org.bo/inf513/grupo17sa/` y verificar:

- [ ] Carga el landing con estilos.
- [ ] Navegar entre páginas funciona (Menú, Ingresar, etc.).
- [ ] **Recargar con F5 en una ruta interna** (ej. `/dashboard/catalogo`) NO da "Not Found".
- [ ] Login con `cliente@tucafe.bo` / `password`.
- [ ] Crear producto con imagen (dashboard, rol admin) — sin error 500.
- [ ] El ícono (favicon) aparece en la pestaña.

---

## 13. Pago QR (PagoFácil) — verificación

En el servidor **NO se necesita ngrok**: el callback va al dominio público real.

```bash
php artisan config:clear
php artisan pagofacil:metodos        # debe listar el método 34 (login OK)
php artisan route:list | grep -i "pago\|callback"
```

Flujo de prueba (usar **Bs 0.10** para no gastar dinero real; mínimo de PagoFácil):

1. Bajar el precio de un producto a `0.10` (dashboard, rol Propietario).
2. Cliente arma pedido → Vendedor cierra venta (contado) → Cliente en **Mis pagos** → **Pagar con QR**.
3. Aparece el **QR real** (con monto y vencimiento).
4. Pagar con la app bancaria (sandbox). En el servidor:

```bash
tail -f storage/logs/laravel.log
```

5. **El callback confirma solo**: en el log aparece algo como
   `PagoFácil callback {"PedidoID":"...","Estado":2,...}` y la venta pasa a `pagado`.
   - Respaldo: botón **"Verificar pago"** (consulta `query-transaction`).

---

## Resumen de todos los ajustes específicos del servidor

| Área | Ajuste | Dónde |
|------|--------|-------|
| BD | `DB_HOST=127.0.0.1`, BD `db_grupo17sa` | `.env` |
| Timezone | backend en UTC; `fechaLocal()` convierte a `America/La_Paz` | `constants.js` + vistas (requiere `npm run build`) |
| Assets | `ASSET_URL=.../inf513/grupo17sa` | `.env` |
| API frontend | `VITE_API_BASE_URL=.../inf513/grupo17sa/api` | `.env` + `useApi.js` |
| Vite | `base: '/inf513/grupo17sa/build/'` | `vite.config.js` |
| Navegación/F5 | interceptor `router.on('before')` | `resources/js/app.js` |
| Cache/sesiones | `CACHE_STORE=database`, `SESSION_DRIVER=database` + tablas | `.env` + migraciones |
| Servido | symlinks de `public/` en el HOME | `/home/grupo17sa/` |
| Rewrite | `RewriteBase /inf513/grupo17sa/` | `tucafe-web/public/.htaccess` |
| Favicon | `asset('favicon.*')` | `app.blade.php` |
| Permisos | `777` en `public/images`, `storage`, `bootstrap/cache` | filesystem |
| PagoFácil | callback al dominio real, sin ngrok | `.env` |

---

## Redesplegar (cambios de código)

Cuando se hace `git pull` con cambios de frontend:

```bash
cd /home/grupo17sa/tucafe-web
git pull
composer install --optimize-autoloader --no-dev   # si cambió composer.json
npm install                                        # si cambió package.json
npm run build                                      # SIEMPRE que cambie el front
php artisan migrate                                # si hay migraciones nuevas
php artisan optimize:clear
php artisan config:cache
```

Los symlinks del §8 no hay que recrearlos (apuntan a rutas que no cambian).
