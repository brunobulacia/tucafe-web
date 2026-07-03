<script setup>
import { ref, onMounted } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Paginador from '@/Components/Paginador.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';
import { precioBs, fechaLocal } from '@/constants';

const { iniciar, autenticado, puede } = useAuth();
const ventas = ref([]);
const filtroTipo = ref('');
const filtroPago = ref('');
const desde = ref('');
const hasta = ref('');
const cargando = ref(true);

// Totales calculados en el servidor sobre TODO el filtro (no solo la página visible).
const totales = ref({ cantidad: 0, monto: 0, pendiente: 0 });
const pagina = ref(1);
const paginas = ref(1);
const total = ref(0);

async function cargar(pag = 1) {
    cargando.value = true;
    try {
        const params = { page: pag };
        if (filtroTipo.value) params.tipo = filtroTipo.value;
        if (filtroPago.value) params.estado_pago = filtroPago.value;
        if (desde.value) params.desde = desde.value;
        if (hasta.value) params.hasta = hasta.value;
        const { data } = await api.get('/ventas', { params });
        ventas.value = data.data;
        totales.value = data.totales;
        pagina.value = data.pagina;
        paginas.value = data.paginas;
        total.value = data.total;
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
            <select v-model="filtroTipo" class="select select--mini" @change="cargar()">
                <option value="">Contado y crédito</option>
                <option value="contado">Contado</option>
                <option value="credito">Crédito</option>
            </select>
            <select v-model="filtroPago" class="select select--mini" @change="cargar()">
                <option value="">Todo estado de pago</option>
                <option value="pendiente">Pendiente</option>
                <option value="pagado">Pagado</option>
            </select>
            <label class="fila" style="gap:.35rem; font-size:.9rem;">Desde
                <input v-model="desde" type="date" class="input input--fecha" @change="cargar()" />
            </label>
            <label class="fila" style="gap:.35rem; font-size:.9rem;">Hasta
                <input v-model="hasta" type="date" class="input input--fecha" @change="cargar()" />
            </label>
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
            <Paginador :pagina="pagina" :paginas="paginas" :total="total" @cambiar="cargar" />
        </div>
    </AppLayout>
</template>

<style scoped>
.select--mini { width: auto; }
.input--fecha { width: auto; padding: .35rem .5rem; }
</style>
