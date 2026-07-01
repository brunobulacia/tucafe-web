<script setup>
import { ref, onMounted } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { RefreshCw } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';
import { fechaLocal } from '@/constants';

const { iniciar, autenticado, puede } = useAuth();
const registros = ref([]);
const filtroAccion = ref('');

async function cargar() {
    const params = filtroAccion.value ? { accion: filtroAccion.value } : {};
    const { data } = await api.get('/bitacora', { params });
    registros.value = data;
}

const claseAccion = (a) => ({
    login_ok: 'badge--exito', logout: '', login_fallido: 'badge--error',
    acceso_recurso: 'badge--aviso', accion: '',
}[a] || '');

onMounted(async () => {
    await iniciar();
    if (!autenticado.value || !puede('bitacora', 'ver')) { router.visit('/home'); return; }
    await cargar();
});
</script>

<template>
    <Head title="Bitácora" />
    <AppLayout titulo="Bitácora de Auditoría">
        <div class="fila mt-1" style="gap:.5rem;">
            <select v-model="filtroAccion" class="select select--mini" @change="cargar">
                <option value="">Todas las acciones</option>
                <option value="login_ok">Login exitoso</option>
                <option value="login_fallido">Login fallido</option>
                <option value="logout">Logout</option>
                <option value="acceso_recurso">Acceso a recurso</option>
                <option value="accion">Acción</option>
            </select>
            <button class="btn btn--secundario" aria-label="Actualizar" @click="cargar"><RefreshCw :size="16" /></button>
        </div>

        <div class="card mt-2" style="overflow-x:auto;">
            <table class="tabla">
                <thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Recurso</th><th>Descripción</th><th>IP</th></tr></thead>
                <tbody>
                    <tr v-for="r in registros" :key="r.id">
                        <td class="text-suave" style="white-space:nowrap;">{{ fechaLocal(r.fecha) }}</td>
                        <td>{{ r.usuario }}</td>
                        <td><span class="badge" :class="claseAccion(r.accion)">{{ r.accion }}</span></td>
                        <td>{{ r.recurso }}</td>
                        <td>{{ r.descripcion }}</td>
                        <td class="text-suave">{{ r.ip }}</td>
                    </tr>
                    <tr v-if="!registros.length"><td colspan="6" class="text-suave">Sin registros.</td></tr>
                </tbody>
            </table>
        </div>
    </AppLayout>
</template>

<style scoped>
.select--mini { width: auto; }
</style>
