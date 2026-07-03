<script setup>
import { ref, onMounted } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { RefreshCw } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import Paginador from '@/Components/Paginador.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';
import { fechaLocal } from '@/constants';

const { iniciar, autenticado, puede } = useAuth();
const registros = ref([]);
const filtroAccion = ref('');
const desde = ref('');
const hasta = ref('');
const pagina = ref(1);
const paginas = ref(1);
const total = ref(0);

async function cargar(pag = 1) {
    const params = { page: pag };
    if (filtroAccion.value) params.accion = filtroAccion.value;
    if (desde.value) params.desde = desde.value;
    if (hasta.value) params.hasta = hasta.value;
    const { data } = await api.get('/bitacora', { params });
    registros.value = data.data;
    pagina.value = data.pagina;
    paginas.value = data.paginas;
    total.value = data.total;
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
        <div class="fila mt-1" style="gap:.5rem; flex-wrap:wrap;">
            <select v-model="filtroAccion" class="select select--mini" aria-label="Filtrar por acción" @change="cargar()">
                <option value="">Todas las acciones</option>
                <option value="login_ok">Login exitoso</option>
                <option value="login_fallido">Login fallido</option>
                <option value="logout">Logout</option>
                <option value="acceso_recurso">Acceso a recurso</option>
                <option value="accion">Acción</option>
            </select>
            <label class="fila" style="gap:.35rem; font-size:.9rem;">Desde
                <input v-model="desde" type="date" class="input input--fecha" @change="cargar()" />
            </label>
            <label class="fila" style="gap:.35rem; font-size:.9rem;">Hasta
                <input v-model="hasta" type="date" class="input input--fecha" @change="cargar()" />
            </label>
            <button class="btn btn--secundario" aria-label="Actualizar" @click="cargar(pagina)"><RefreshCw :size="16" /></button>
            <span class="text-suave" style="font-size:.85rem; margin-left:auto;">{{ total }} registros</span>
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
            <Paginador :pagina="pagina" :paginas="paginas" :total="total" @cambiar="cargar" />
        </div>
    </AppLayout>
</template>

<style scoped>
.select--mini { width: auto; }
.input--fecha { width: auto; padding: .35rem .5rem; }
</style>
