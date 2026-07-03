<script setup>
import { computed } from 'vue';
import { usePage, Link } from '@inertiajs/vue3';
import { Home, ChevronRight } from 'lucide-vue-next';

// Etiqueta por ruta exacta. Las páginas del panel cuelgan de "Panel" (/home).
const RUTAS = {
    '/catalogo': 'Menú',
    '/carrito': 'Carrito',
    '/checkout': 'Finalizar pedido',
    '/mis-pedidos': 'Mis pedidos',
    '/mis-pagos': 'Mis pagos',
    '/home': 'Mi cuenta',
    '/login': 'Ingresar',
    '/registro': 'Crear cuenta',
    '/dashboard/catalogo': 'Catálogo',
    '/dashboard/usuarios': 'Usuarios',
    '/dashboard/mesas': 'Mesas',
    '/dashboard/pedidos': 'Pedidos',
    '/dashboard/cocina': 'Cocina',
    '/dashboard/ventas': 'Ventas',
    '/dashboard/delivery': 'Delivery',
    '/dashboard/pagos': 'Pagos',
    '/dashboard/reportes': 'Reportes',
    '/dashboard/bitacora': 'Bitácora',
    '/dashboard/permisos': 'Matriz de acceso',
};

const page = usePage();

const migas = computed(() => {
    const path = (page.url || '/').split('?')[0].replace(/\/$/, '') || '/';
    if (path === '/') return [];

    const lista = [{ href: '/', label: 'Inicio', icono: true }];
    if (path.startsWith('/dashboard/')) {
        lista.push({ href: '/home', label: 'Panel' });
    }
    const etiqueta = RUTAS[path] ?? decodeURIComponent(path.split('/').pop()).replace(/-/g, ' ');
    lista.push({ label: etiqueta });
    return lista;
});
</script>

<template>
    <nav v-if="migas.length" class="migas" aria-label="Ruta de navegación">
        <ol>
            <li v-for="(m, i) in migas" :key="i">
                <Link v-if="m.href" :href="m.href" class="migas__link">
                    <Home v-if="m.icono" :size="14" aria-hidden="true" />
                    <span :class="{ 'sr-only': m.icono }">{{ m.label }}</span>
                </Link>
                <span v-else class="migas__actual" aria-current="page">{{ m.label }}</span>
                <ChevronRight v-if="i < migas.length - 1" :size="14" class="migas__sep" aria-hidden="true" />
            </li>
        </ol>
    </nav>
</template>

<style scoped>
.migas { font-size: .85rem; margin-bottom: .75rem; }
.migas ol { list-style: none; margin: 0; padding: 0; display: flex; flex-wrap: wrap; align-items: center; gap: .35rem; }
.migas li { display: inline-flex; align-items: center; gap: .35rem; }
.migas__link {
    display: inline-flex; align-items: center; gap: .3rem;
    color: var(--color-enlace, var(--color-texto-suave)); font-weight: 600;
}
.migas__link:hover { text-decoration: underline; }
.migas__sep { color: var(--color-texto-suave); }
.migas__actual { color: var(--color-texto-suave); }
</style>
