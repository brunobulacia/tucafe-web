# Tu Café · Cotoca ☕

Sistema web de gestión de pedidos, delivery y pagos para la cafetería **"Tu Café - Cotoca"**.
Proyecto académico de Tecnología Web — arquitectura de **3 capas** y patrón **MVC-MVVM**.

**Stack:** PHP 8.4 + Laravel 12 · Inertia.js 2 + Vue 3 · JWT · PostgreSQL · PagoFácil (QR).

---

## 🚀 Empezar (¿clonaste el repo? leé esto primero)

👉 **[docs/SETUP_QR_PAGOFACIL.md](docs/SETUP_QR_PAGOFACIL.md)** — guía paso a paso para
levantar el proyecto **con el pago por QR funcionando localmente, sin túnel**.

TL;DR:
```bash
composer install && npm install
cp .env.example .env
php artisan key:generate && php artisan jwt:secret --force
# editar .env: DB (PostgreSQL) + credenciales PagoFácil (las pasa el dueño)
createdb tucafe_db
php artisan migrate:fresh --seed
npm run start          # → http://127.0.0.1:8000
```
Login demo: `cliente@tucafe.bo` / `password` (todos los usuarios usan `password`).

> ⚠️ No uses `npm run dev` (la ruta tiene `#` y rompe el dev server de Vite). Usá `npm run start`.

---

## 📚 Documentación

| Doc | Contenido |
|-----|-----------|
| [docs/SETUP_QR_PAGOFACIL.md](docs/SETUP_QR_PAGOFACIL.md) | **Instalación desde cero** + setup del QR (con/sin ngrok) |
| [docs/GUIA_DE_PRUEBA.md](docs/GUIA_DE_PRUEBA.md) | Recorrido end-to-end (cliente pide → cocina → delivery → pago QR) |
| [docs/PAGOFACIL_IMPLEMENTACION.md](docs/PAGOFACIL_IMPLEMENTACION.md) | Cómo está integrado PagoFácil (modo real/simulado, callback, verificar) |
| [docs/INTEGRACION_QR_PAGOFACIL.md](docs/INTEGRACION_QR_PAGOFACIL.md) | Contrato de la API de PagoFácil (MasterQR v2) |
| [docs/DESARROLLO_CONTEXTO_CLAUDE_CODE.md](docs/DESARROLLO_CONTEXTO_CLAUDE_CODE.md) | Especificación funcional (actores, 8 CU, modelo de datos) |
| [CLAUDE.md](CLAUDE.md) | Convenciones de arquitectura y decisiones del proyecto |

---

## ✅ Funcionalidades (10 requisitos del proyecto)

Diseño y navegación · 2+ roles del negocio + menú dinámico · MVC-MVVM · Matriz de acceso +
Bitácora · 3 temas + accesibilidad · validación en español · contador de visitas ·
estadísticas de negocio y acceso · búsqueda · **pagos electrónicos (QR PagoFácil + cuotas)**.

## 👥 Roles

Propietario (admin) · Vendedor · Cliente · Cocinero · Repartidor.
Solo el Cliente se auto-registra; el personal lo da de alta el Propietario.

[![Open in Visual Studio Code](https://classroom.github.com/assets/open-in-vscode-2e0aaae1b6195c2367325f4f02e2d04e9abb55f0b24a779b69b11b9e10269abc.svg)](https://classroom.github.com/online_ide?assignment_repo_id=24199680&assignment_repo_type=AssignmentRepo)
