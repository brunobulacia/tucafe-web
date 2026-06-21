<script setup>
import { computed, onMounted } from 'vue';
import { Head, router, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useAuth } from '@/composables/useAuth';
import { Rol } from '@/constants';

const { estado, autenticado, iniciar, puede } = useAuth();

onMounted(async () => {
    await iniciar();
    if (!autenticado.value) router.visit('/login');
});

const esCliente = computed(() => estado.usuario?.rol_id === Rol.CLIENTE);

// Accesos directos según permisos (matriz de acceso → menú dinámico).
const accesos = computed(() => [
    { recurso: 'usuarios', titulo: '👥 Usuarios', url: '/dashboard/usuarios' },
    { recurso: 'catalogo', titulo: '🍽️ Catálogo', url: '/dashboard/catalogo' },
    { recurso: 'mesas', titulo: '🪑 Mesas', url: '/dashboard/mesas' },
    { recurso: 'pedidos', titulo: '🧾 Pedidos', url: '/dashboard/pedidos' },
    { recurso: 'cocina', titulo: '👨‍🍳 Cocina', url: '/dashboard/cocina' },
    { recurso: 'delivery', titulo: '🛵 Delivery', url: '/dashboard/delivery' },
    { recurso: 'ventas', titulo: '💰 Ventas', url: '/dashboard/ventas' },
    { recurso: 'pagos', titulo: '💳 Pagos', url: '/dashboard/pagos' },
    { recurso: 'reportes', titulo: '📊 Reportes', url: '/dashboard/reportes' },
    { recurso: 'bitacora', titulo: '📋 Bitácora', url: '/dashboard/bitacora' },
    { recurso: 'permisos', titulo: '🔐 Matriz de acceso', url: '/dashboard/permisos' },
]
    // El Cliente no entra a paneles de gestión; usa sus vistas propias.
    .filter((a) => !esCliente.value && puede(a.recurso, 'ver')));

// Accesos propios del Cliente.
const accesosCliente = computed(() => esCliente.value ? [
    { titulo: '🍽️ Ver menú', url: '/catalogo' },
    { titulo: '🛒 Mi carrito', url: '/carrito' },
    { titulo: '🧾 Mis pedidos', url: '/mis-pedidos' },
    { titulo: '💳 Mis pagos', url: '/mis-pagos' },
] : []);
</script>

<template>
    <Head title="Mi cuenta" />
    <AppLayout :titulo="`Hola, ${estado.usuario?.nombre ?? ''}`">
        <div v-if="autenticado" class="pila">
            <div class="card">
                <p class="text-suave">
                    Rol: <span class="badge">{{ estado.usuario.rol }}</span>
                    · {{ estado.usuario.correo }}
                </p>
            </div>

            <h2>Accesos</h2>
            <div class="grid-cards">
                <Link v-for="a in accesos" :key="a.recurso" :href="a.url" class="card acceso">
                    <strong>{{ a.titulo }}</strong>
                </Link>
                <Link v-for="a in accesosCliente" :key="a.url" :href="a.url" class="card acceso">
                    <strong>{{ a.titulo }}</strong>
                </Link>
                <p v-if="!accesos.length && !accesosCliente.length" class="text-suave">
                    Aún no tenés módulos asignados. Explorá el <Link href="/catalogo">menú</Link>.
                </p>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.acceso { display: flex; align-items: center; min-height: 80px; font-size: 1.05rem; transition: transform .12s ease; }
.acceso:hover { transform: translateY(-3px); text-decoration: none; box-shadow: var(--sombra-fuerte); }
</style>
