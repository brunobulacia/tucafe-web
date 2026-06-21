<script setup>
import { computed, onMounted } from 'vue';
import { Head, router, Link } from '@inertiajs/vue3';
import {
    Users, UtensilsCrossed, Armchair, ClipboardList, ChefHat, Bike,
    Wallet, CreditCard, BarChart3, ScrollText, ShieldCheck, ShoppingCart,
} from 'lucide-vue-next';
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
    { recurso: 'usuarios', titulo: 'Usuarios', icon: Users, url: '/dashboard/usuarios' },
    { recurso: 'catalogo', titulo: 'Catálogo', icon: UtensilsCrossed, url: '/dashboard/catalogo' },
    { recurso: 'mesas', titulo: 'Mesas', icon: Armchair, url: '/dashboard/mesas' },
    { recurso: 'pedidos', titulo: 'Pedidos', icon: ClipboardList, url: '/dashboard/pedidos' },
    { recurso: 'cocina', titulo: 'Cocina', icon: ChefHat, url: '/dashboard/cocina' },
    { recurso: 'delivery', titulo: 'Delivery', icon: Bike, url: '/dashboard/delivery' },
    { recurso: 'ventas', titulo: 'Ventas', icon: Wallet, url: '/dashboard/ventas' },
    { recurso: 'pagos', titulo: 'Pagos', icon: CreditCard, url: '/dashboard/pagos' },
    { recurso: 'reportes', titulo: 'Reportes', icon: BarChart3, url: '/dashboard/reportes' },
    { recurso: 'bitacora', titulo: 'Bitácora', icon: ScrollText, url: '/dashboard/bitacora' },
    { recurso: 'permisos', titulo: 'Matriz de acceso', icon: ShieldCheck, url: '/dashboard/permisos' },
]
    // El Cliente no entra a paneles de gestión; usa sus vistas propias.
    .filter((a) => !esCliente.value && puede(a.recurso, 'ver')));

// Accesos propios del Cliente.
const accesosCliente = computed(() => esCliente.value ? [
    { titulo: 'Ver menú', icon: UtensilsCrossed, url: '/catalogo' },
    { titulo: 'Mi carrito', icon: ShoppingCart, url: '/carrito' },
    { titulo: 'Mis pedidos', icon: ClipboardList, url: '/mis-pedidos' },
    { titulo: 'Mis pagos', icon: CreditCard, url: '/mis-pagos' },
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
                    <component :is="a.icon" :size="24" :stroke-width="1.75" />
                    <strong>{{ a.titulo }}</strong>
                </Link>
                <Link v-for="a in accesosCliente" :key="a.url" :href="a.url" class="card acceso">
                    <component :is="a.icon" :size="24" :stroke-width="1.75" />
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
.acceso {
    display: flex; align-items: center; gap: .75rem;
    min-height: 80px; font-size: 1.05rem; color: var(--color-texto);
    transition: transform .12s ease, box-shadow .12s ease;
}
.acceso :deep(svg) { color: var(--color-primario); flex-shrink: 0; }
.acceso:hover { transform: translateY(-3px); text-decoration: none; box-shadow: var(--sombra-fuerte); }
</style>
