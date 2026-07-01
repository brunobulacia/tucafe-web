<script setup>
import { ref, onMounted, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';
import { precioBs, fechaLocal } from '@/constants';

const { iniciar, autenticado, puede } = useAuth();
const ventas = ref([]);
const filtroTipo = ref('');
const filtroPago = ref('');
const cargando = ref(true);

const totales = computed(() => ({
    cantidad: ventas.value.length,
    monto: ventas.value.reduce((s, v) => s + v.total, 0),
    pendiente: ventas.value.filter((v) => v.estado_pago === 'pendiente').reduce((s, v) => s + v.total, 0),
}));

async function cargar() {
    cargando.value = true;
    try {
        const params = {};
        if (filtroTipo.value) params.tipo = filtroTipo.value;
        if (filtroPago.value) params.estado_pago = filtroPago.value;
        const { data } = await api.get('/ventas', { params });
        ventas.value = data;
    } finally {
        cargando.value = false;
    }
}

onMounted(async () => {
    await iniciar();
    if (!autenticado.value || !puede('ventas', 'ver')) { router.visit('/home'); return; }
    await cargar();
});
</script>

<template>
    <Head title="Ventas" />
    <AppLayout titulo="Gestión de Ventas">
        <div class="grid-cards">
            <div class="card"><div class="text-suave">Ventas</div><strong style="font-size:1.5rem;">{{ totales.cantidad }}</strong></div>
            <div class="card"><div class="text-suave">Monto total</div><strong style="font-size:1.5rem;">{{ precioBs(totales.monto) }}</strong></div>
            <div class="card"><div class="text-suave">Por cobrar</div><strong style="font-size:1.5rem; color:var(--color-aviso);">{{ precioBs(totales.pendiente) }}</strong></div>
        </div>

        <div class="fila mt-4" style="gap:.75rem; flex-wrap:wrap;">
            <select v-model="filtroTipo" class="select select--mini" @change="cargar">
                <option value="">Contado y crédito</option>
                <option value="contado">Contado</option>
                <option value="credito">Crédito</option>
            </select>
            <select v-model="filtroPago" class="select select--mini" @change="cargar">
                <option value="">Todo estado de pago</option>
                <option value="pendiente">Pendiente</option>
                <option value="pagado">Pagado</option>
            </select>
        </div>

        <div class="card mt-2" style="overflow-x:auto;">
            <table class="tabla">
                <thead><tr><th>#</th><th>Cliente</th><th>Tipo</th><th>Total</th><th>Pago</th><th>Fecha</th></tr></thead>
                <tbody>
                    <tr v-for="v in ventas" :key="v.id">
                        <td>{{ v.id }}</td>
                        <td>{{ v.cliente }}</td>
                        <td><span class="badge">{{ v.tipo }}</span></td>
                        <td>{{ precioBs(v.total) }}</td>
                        <td><span class="badge" :class="v.estado_pago === 'pagado' ? 'badge--exito' : 'badge--aviso'">{{ v.estado_pago }}</span></td>
                        <td class="text-suave">{{ fechaLocal(v.fecha) }}</td>
                    </tr>
                    <tr v-if="!ventas.length"><td colspan="6" class="text-suave">Sin ventas.</td></tr>
                </tbody>
            </table>
        </div>
    </AppLayout>
</template>

<style scoped>
.select--mini { width: auto; }
</style>
