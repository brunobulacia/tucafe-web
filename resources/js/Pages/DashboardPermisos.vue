<script setup>
import { ref, onMounted } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';

const { iniciar, autenticado, puede } = useAuth();
const roles = ref([]);
const recursos = ref([]);
const permisos = ref({});
const rolActivo = ref(null);
const mensaje = ref('');
const puedeEditar = ref(false);

const acciones = ['ver', 'crear', 'editar', 'eliminar'];

async function cargar() {
    const { data } = await api.get('/permisos/matriz');
    roles.value = data.roles;
    recursos.value = data.recursos;
    permisos.value = data.permisos;
    rolActivo.value ??= data.roles[0]?.id;
}

function celda(rolId, recursoId) {
    return permisos.value[`${rolId}-${recursoId}`] || { ver: false, crear: false, editar: false, eliminar: false };
}

async function alternar(recursoId, accion) {
    if (!puedeEditar.value) return;
    const actual = celda(rolActivo.value, recursoId);
    const nuevo = { ...actual, [accion]: !actual[accion] };
    // 'ver' es prerequisito: si se quita ver, se quitan las demás.
    if (accion === 'ver' && !nuevo.ver) {
        nuevo.crear = nuevo.editar = nuevo.eliminar = false;
    }
    if (accion !== 'ver' && nuevo[accion]) {
        nuevo.ver = true;
    }
    try {
        await api.put('/permisos/matriz', { rol_id: rolActivo.value, recurso_id: recursoId, ...nuevo });
        permisos.value[`${rolActivo.value}-${recursoId}`] = nuevo;
        mensaje.value = 'Permiso actualizado.';
    } catch (e) {
        mensaje.value = e.response?.data?.message || 'No se pudo actualizar.';
    }
}

onMounted(async () => {
    await iniciar();
    if (!autenticado.value || !puede('permisos', 'ver')) { router.visit('/home'); return; }
    puedeEditar.value = puede('permisos', 'editar');
    await cargar();
});
</script>

<template>
    <Head title="Matriz de acceso" />
    <AppLayout titulo="Matriz de Acceso">
        <p v-if="mensaje" class="alerta alerta--exito" role="status">{{ mensaje }}</p>
        <p class="text-suave">Configurá qué puede hacer cada rol sobre cada módulo del sistema.</p>

        <div class="fila mt-1" style="gap:.5rem; flex-wrap:wrap;">
            <button v-for="r in roles" :key="r.id" class="btn"
                    :class="{ 'btn--secundario': rolActivo !== r.id }" @click="rolActivo = r.id">
                {{ r.nombre }}
            </button>
        </div>

        <div class="card mt-2" style="overflow-x:auto;">
            <table class="tabla">
                <thead>
                    <tr><th>Módulo</th><th v-for="a in acciones" :key="a" style="text-transform:capitalize;">{{ a }}</th></tr>
                </thead>
                <tbody>
                    <tr v-for="rec in recursos" :key="rec.id">
                        <td><strong>{{ rec.nombre }}</strong><br><small class="text-suave">{{ rec.clave }}</small></td>
                        <td v-for="a in acciones" :key="a">
                            <input type="checkbox" :checked="celda(rolActivo, rec.id)[a]"
                                   :disabled="!puedeEditar" @change="alternar(rec.id, a)" />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AppLayout>
</template>
