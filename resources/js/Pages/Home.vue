<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Head, router, Link } from '@inertiajs/vue3';
import {
    Users, UtensilsCrossed, Armchair, ClipboardList, ChefHat, Bike,
    Wallet, CreditCard, BarChart3, ScrollText, ShieldCheck, ShoppingCart,
    Pencil, X, KeyRound,
} from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';
import { useToast } from '@/composables/useUI';
import { Rol } from '@/constants';

const { estado, autenticado, iniciar, puede, actualizarUsuario } = useAuth();
const toast = useToast();

// --- Modal "Mi perfil" (datos + contraseña; sin ruta nueva) ---
const modalPerfil = ref(false);
const guardando = ref(false);
const formPerfil = ref({ nombre: '', apellido: '', telefono: '' });
const formPass = ref({ password_actual: '', password: '', password_confirmation: '' });
const erroresPerfil = ref({});
const erroresPass = ref({});

function abrirPerfil() {
    formPerfil.value = {
        nombre: estado.usuario?.nombre ?? '',
        apellido: estado.usuario?.apellido ?? '',
        telefono: estado.usuario?.telefono ?? '',
    };
    formPass.value = { password_actual: '', password: '', password_confirmation: '' };
    erroresPerfil.value = {};
    erroresPass.value = {};
    modalPerfil.value = true;
}

async function guardarPerfil() {
    erroresPerfil.value = {};
    guardando.value = true;
    try {
        const { data } = await api.put('/auth/perfil', formPerfil.value);
        actualizarUsuario(data.usuario);
        toast.exito('Perfil actualizado.');
        modalPerfil.value = false;
    } catch (e) {
        if (e.response?.status === 422) erroresPerfil.value = e.response.data.errors || {};
        else toast.error(e.response?.data?.message || 'No se pudo actualizar el perfil.');
    } finally {
        guardando.value = false;
    }
}

async function guardarPassword() {
    erroresPass.value = {};
    guardando.value = true;
    try {
        await api.put('/auth/password', formPass.value);
        toast.exito('Contraseña actualizada.');
        formPass.value = { password_actual: '', password: '', password_confirmation: '' };
    } catch (e) {
        if (e.response?.status === 422) erroresPass.value = e.response.data.errors || {};
        else toast.error(e.response?.data?.message || 'No se pudo cambiar la contraseña.');
    } finally {
        guardando.value = false;
    }
}

function teclaEscape(e) {
    if (e.key === 'Escape') modalPerfil.value = false;
}

onMounted(async () => {
    document.addEventListener('keydown', teclaEscape);
    await iniciar();
    if (!autenticado.value) router.visit('/login');
});
onUnmounted(() => document.removeEventListener('keydown', teclaEscape));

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
            <div class="card fila-entre" style="flex-wrap:wrap; gap:.75rem;">
                <p class="text-suave" style="margin:0;">
                    Rol: <span class="badge">{{ estado.usuario.rol }}</span>
                    · {{ estado.usuario.correo }}
                    <template v-if="estado.usuario.telefono"> · Tel. {{ estado.usuario.telefono }}</template>
                </p>
                <button class="btn btn--secundario fila" style="gap:.4rem;" @click="abrirPerfil">
                    <Pencil :size="15" /> Editar perfil
                </button>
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

        <!-- Modal Mi perfil -->
        <Transition name="modal">
            <div v-if="modalPerfil" class="modal-overlay" @click.self="modalPerfil = false">
                <div class="modal-perfil" role="dialog" aria-modal="true" aria-label="Editar mi perfil">
                    <div class="fila-entre">
                        <h3 style="margin:0;">Mi perfil</h3>
                        <button class="btn btn--secundario btn--mini" aria-label="Cerrar" @click="modalPerfil = false"><X :size="16" /></button>
                    </div>

                    <p class="text-suave mt-1" style="font-size:.85rem;">
                        Correo: <strong>{{ estado.usuario?.correo }}</strong> · CI: <strong>{{ estado.usuario?.ci }}</strong> (no editables)
                    </p>

                    <div class="fila mt-1" style="gap:.75rem; align-items:flex-start;">
                        <div class="campo" style="flex:1;">
                            <label class="label">Nombre</label>
                            <input v-model="formPerfil.nombre" class="input" />
                            <p v-if="erroresPerfil.nombre" class="error-text">{{ erroresPerfil.nombre[0] }}</p>
                        </div>
                        <div class="campo" style="flex:1;">
                            <label class="label">Apellido</label>
                            <input v-model="formPerfil.apellido" class="input" />
                            <p v-if="erroresPerfil.apellido" class="error-text">{{ erroresPerfil.apellido[0] }}</p>
                        </div>
                    </div>
                    <div class="campo">
                        <label class="label">Teléfono</label>
                        <input v-model="formPerfil.telefono" class="input" />
                        <p v-if="erroresPerfil.telefono" class="error-text">{{ erroresPerfil.telefono[0] }}</p>
                    </div>
                    <button class="btn" :disabled="guardando" @click="guardarPerfil">Guardar datos</button>

                    <hr class="mt-2" style="border:0; border-top:1px solid var(--color-borde);" />

                    <h4 class="fila mt-1" style="gap:.4rem; margin-bottom:.5rem;"><KeyRound :size="16" /> Cambiar contraseña</h4>
                    <div class="campo">
                        <label class="label">Contraseña actual</label>
                        <input v-model="formPass.password_actual" class="input" type="password" autocomplete="current-password" />
                        <p v-if="erroresPass.password_actual" class="error-text">{{ erroresPass.password_actual[0] }}</p>
                    </div>
                    <div class="fila" style="gap:.75rem; align-items:flex-start;">
                        <div class="campo" style="flex:1;">
                            <label class="label">Nueva contraseña</label>
                            <input v-model="formPass.password" class="input" type="password" autocomplete="new-password" />
                            <p v-if="erroresPass.password" class="error-text">{{ erroresPass.password[0] }}</p>
                        </div>
                        <div class="campo" style="flex:1;">
                            <label class="label">Repetir nueva</label>
                            <input v-model="formPass.password_confirmation" class="input" type="password" autocomplete="new-password" />
                        </div>
                    </div>
                    <button class="btn btn--secundario" :disabled="guardando" @click="guardarPassword">Cambiar contraseña</button>
                </div>
            </div>
        </Transition>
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

.btn--mini { padding: .3rem .6rem; font-size: .85rem; }
.modal-overlay {
    position: fixed; inset: 0; z-index: 120;
    background: rgba(0, 0, 0, 0.45);
    display: flex; align-items: center; justify-content: center; padding: 1rem;
}
.modal-perfil {
    background: var(--color-superficie); color: var(--color-texto);
    border: 1px solid var(--color-borde); border-radius: var(--radio);
    box-shadow: var(--sombra-fuerte); padding: 1.5rem;
    width: 100%; max-width: 480px; max-height: 92vh; overflow-y: auto;
}
.modal-enter-active, .modal-leave-active { transition: opacity .2s ease; }
.modal-enter-active .modal-perfil, .modal-leave-active .modal-perfil { transition: transform .2s ease; }
.modal-enter-from, .modal-leave-to { opacity: 0; }
.modal-enter-from .modal-perfil, .modal-leave-to .modal-perfil { transform: scale(.94); }
</style>
