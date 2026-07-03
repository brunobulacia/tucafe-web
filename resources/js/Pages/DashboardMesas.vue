<script setup>
import { ref, onMounted, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Pencil, Trash2 } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';
import { useConfirm, useToast } from '@/composables/useUI';

const { iniciar, autenticado, puede } = useAuth();
const { confirmar } = useConfirm();
const toast = useToast();

const mesas = ref([]);
const mensaje = ref('');
const errores = ref({});
const form = ref({ id: null, numero: '', capacidad: 4 });

const puedeCrear = computed(() => puede('mesas', 'crear'));
const puedeEditar = computed(() => puede('mesas', 'editar'));
const puedeEliminar = computed(() => puede('mesas', 'eliminar'));

// Transiciones válidas de la máquina de estados (libre ↔ ocupada / reservada).
const TRANSICIONES = {
    libre: ['ocupada', 'reservada'],
    ocupada: ['libre'],
    reservada: ['ocupada', 'libre'],
};
const ACCIONES = { ocupada: 'Ocupar', reservada: 'Reservar', libre: 'Liberar' };

async function cargar() {
    const { data } = await api.get('/admin/mesas');
    mesas.value = data;
}
function nueva() { form.value = { id: null, numero: '', capacidad: 4 }; errores.value = {}; }
async function guardar() {
    errores.value = {};
    try {
        if (form.value.id) await api.put(`/admin/mesas/${form.value.id}`, form.value);
        else await api.post('/admin/mesas', form.value);
        mensaje.value = 'Mesa guardada.';
        nueva();
        await cargar();
    } catch (e) {
        if (e.response?.status === 422) errores.value = e.response.data.errors || {};
        else mensaje.value = e.response?.data?.message || 'Error.';
    }
}
async function cambiarEstado(mesa, estado) {
    try {
        await api.patch(`/admin/mesas/${mesa.id}/estado`, { estado });
        await cargar();
    } catch (e) {
        mensaje.value = e.response?.data?.message || 'No se pudo cambiar el estado.';
    }
}
async function eliminar(mesa) {
    const ok = await confirmar({
        titulo: 'Eliminar mesa',
        mensaje: `¿Seguro que querés eliminar la mesa ${mesa.numero}?`,
        confirmarTexto: 'Eliminar',
        peligro: true,
    });
    if (!ok) return;
    try {
        await api.delete(`/admin/mesas/${mesa.id}`);
        toast.exito('Mesa eliminada.');
        await cargar();
    } catch (e) {
        toast.error(e.response?.data?.message || 'No se pudo eliminar.');
    }
}

onMounted(async () => {
    await iniciar();
    if (!autenticado.value || !puede('mesas', 'ver')) { router.visit('/home'); return; }
    await cargar();
});
</script>

<template>
    <Head title="Mesas" />
    <AppLayout titulo="Mesas y Salón">
        <p v-if="mensaje" class="alerta alerta--exito" role="status">{{ mensaje }}</p>

        <div v-if="puedeCrear || form.id" class="card mt-2 form-mesa">
            <strong style="white-space:nowrap;">{{ form.id ? `Editar mesa ${form.numero}` : 'Nueva mesa' }}</strong>
            <div class="campo-mesa">
                <label class="label" for="mesa-numero">Número</label>
                <input id="mesa-numero" v-model="form.numero" class="input" type="number" min="1" style="width:110px;" />
                <p v-if="errores.numero" class="error-text">{{ errores.numero[0] }}</p>
            </div>
            <div class="campo-mesa">
                <label class="label" for="mesa-capacidad">Capacidad</label>
                <input id="mesa-capacidad" v-model="form.capacidad" class="input" type="number" min="1" style="width:110px;" />
                <p v-if="errores.capacidad" class="error-text">{{ errores.capacidad[0] }}</p>
            </div>
            <div class="fila" style="gap:.5rem;">
                <button class="btn" @click="guardar">{{ form.id ? 'Actualizar' : 'Crear' }}</button>
                <button v-if="form.id" class="btn btn--secundario" @click="nueva">Cancelar</button>
            </div>
        </div>

        <h3 class="mt-4">Salón</h3>
        <div class="salon">
            <article v-for="m in mesas" :key="m.id" class="mesa" :class="`mesa--${m.estado}`">
                <div class="mesa__num">Mesa {{ m.numero }}</div>
                <div class="text-suave">{{ m.capacidad }} pers.</div>
                <span class="badge mesa__estado">{{ m.estado }}</span>

                <!-- Solo las transiciones válidas desde el estado actual -->
                <div v-if="puedeEditar" class="mesa__acciones">
                    <button v-for="e in TRANSICIONES[m.estado]" :key="e" class="btn btn--mini"
                            :class="{ 'btn--secundario': e !== 'ocupada' }" @click="cambiarEstado(m, e)">
                        {{ ACCIONES[e] }}
                    </button>
                </div>
                <div class="mt-1 fila" style="gap:.4rem;">
                    <button class="btn btn--mini btn--secundario" aria-label="Editar" :disabled="!puedeEditar" @click="form = { id: m.id, numero: m.numero, capacidad: m.capacidad }"><Pencil :size="15" /></button>
                    <button class="btn btn--mini btn--secundario" aria-label="Eliminar" :disabled="!puedeEliminar" @click="eliminar(m)"><Trash2 :size="15" /></button>
                </div>
            </article>
        </div>
    </AppLayout>
</template>

<style scoped>
.form-mesa { display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap; padding: .9rem 1.1rem; }
.form-mesa > strong { align-self: center; }
.campo-mesa { margin: 0; }

.salon { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); margin-top: 1rem; }
.mesa { border-radius: var(--radio); border: 2px solid var(--color-borde); padding: 1rem; text-align: center; background: var(--color-superficie); }
.mesa--libre { border-color: var(--color-exito); }
.mesa--ocupada { border-color: var(--color-error); }
.mesa--reservada { border-color: var(--color-aviso); }
.mesa__num { font-weight: 800; font-size: 1.1rem; }
.mesa__estado { text-transform: capitalize; margin: .5rem 0; }
.mesa__acciones { display: flex; gap: .3rem; justify-content: center; flex-wrap: wrap; }
.btn--mini { padding: .25rem .5rem; font-size: .78rem; text-transform: capitalize; }
</style>
