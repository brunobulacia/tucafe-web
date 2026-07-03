<script setup>
import { ref, onMounted } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Bike, UtensilsCrossed, RefreshCw } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import Paginador from '@/Components/Paginador.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';
import { useConfirm, useToast } from '@/composables/useUI';
import { precioBs } from '@/constants';

const { iniciar, autenticado, puede } = useAuth();
const { confirmar } = useConfirm();
const toast = useToast();
const puedeCobrar = () => puede('ventas', 'crear');
const pedidos = ref([]);
const filtroEstado = ref('');
const filtroTipo = ref('');
const desde = ref('');
const hasta = ref('');
const pagina = ref(1);
const paginas = ref(1);
const total = ref(0);
const cargando = ref(true);

async function cargar(pag = 1) {
    cargando.value = true;
    try {
        const params = { page: pag };
        if (filtroEstado.value) params.estado = filtroEstado.value;
        if (filtroTipo.value) params.tipo_servicio = filtroTipo.value;
        if (desde.value) params.desde = desde.value;
        if (hasta.value) params.hasta = hasta.value;
        const { data } = await api.get('/pedidos', { params });
        pedidos.value = data.data;
        pagina.value = data.pagina;
        paginas.value = data.paginas;
        total.value = data.total;
    } finally {
        cargando.value = false;
    }
}

async function cancelar(p) {
    const ok = await confirmar({
        titulo: 'Cancelar pedido',
        mensaje: `¿Seguro que querés cancelar el pedido #${p.id}?`,
        confirmarTexto: 'Cancelar pedido',
        cancelarTexto: 'Volver',
        peligro: true,
    });
    if (!ok) return;
    try {
        await api.patch(`/pedidos/${p.id}/cancelar`);
        toast.exito(`Pedido #${p.id} cancelado.`);
        await cargar();
    } catch (e) {
        toast.error(e.response?.data?.message || 'No se pudo cancelar.');
    }
}

async function cobrar(p, tipo) {
    try {
        await api.post(`/pedidos/${p.id}/cerrar-venta`, { tipo });
        toast.exito('Venta registrada.');
        await cargar();
    } catch (e) {
        toast.error(e.response?.data?.message || 'No se pudo cerrar la venta.');
    }
}

const claseEstado = (e) => ({
    pendiente: 'badge--aviso', en_preparacion: 'badge--aviso',
    listo: 'badge--exito', entregado: 'badge--exito', cancelado: 'badge--error',
}[e] || '');

onMounted(async () => {
    await iniciar();
    if (!autenticado.value || !puede('pedidos', 'ver')) { router.visit('/home'); return; }
    await cargar();
});
</script>

<template>
    <Head title="Pedidos" />
    <AppLayout titulo="Gestión de Pedidos">
        <div class="fila mt-1" style="gap:.75rem; flex-wrap:wrap;">
            <select v-model="filtroEstado" class="select select--mini" @change="cargar()">
                <option value="">Todos los estados</option>
                <option value="pendiente">Pendiente</option>
                <option value="en_preparacion">En preparación</option>
                <option value="listo">Listo</option>
                <option value="entregado">Entregado</option>
                <option value="cancelado">Cancelado</option>
            </select>
            <select v-model="filtroTipo" class="select select--mini" @change="cargar()">
                <option value="">Local y delivery</option>
                <option value="local">Local</option>
                <option value="delivery">Delivery</option>
            </select>
            <label class="fila" style="gap:.35rem; font-size:.9rem;">Desde
                <input v-model="desde" type="date" class="input input--fecha" @change="cargar()" />
            </label>
            <label class="fila" style="gap:.35rem; font-size:.9rem;">Hasta
                <input v-model="hasta" type="date" class="input input--fecha" @change="cargar()" />
            </label>
            <button class="btn btn--secundario fila" style="gap:.4rem;" @click="cargar()"><RefreshCw :size="16" /> Actualizar</button>
        </div>

        <p v-if="cargando" class="text-suave mt-2">Cargando…</p>
        <p v-else-if="!pedidos.length" class="card text-suave mt-2">No hay pedidos con esos filtros.</p>

        <div v-else class="grid-cards mt-2">
            <article v-for="p in pedidos" :key="p.id" class="card">
                <div class="fila-entre">
                    <strong>#{{ p.id }}</strong>
                    <span class="badge" :class="claseEstado(p.estado)">{{ p.estado.replace('_', ' ') }}</span>
                </div>
                <p class="text-suave fila" style="gap:.4rem;">
                    <template v-if="p.tipo_servicio === 'delivery'"><Bike :size="16" /> Delivery</template>
                    <template v-else><UtensilsCrossed :size="16" /> Mesa {{ p.mesa }}</template>
                    · {{ p.cliente }}
                </p>
                <ul class="detalle">
                    <li v-for="(d, idx) in p.detalles" :key="idx">{{ d.cantidad }}× {{ d.producto }}</li>
                </ul>
                <div class="fila-entre mt-1">
                    <strong>{{ precioBs(p.total) }}</strong>
                    <button v-if="!['entregado','cancelado'].includes(p.estado)" class="btn btn--mini btn--secundario" @click="cancelar(p)">Cancelar</button>
                </div>

                <!-- Cobro (CU6): cerrar venta si aún no tiene y no está cancelado -->
                <div v-if="puedeCobrar() && !p.venta && p.estado !== 'cancelado'" class="fila mt-1" style="gap:.4rem;">
                    <span class="text-suave" style="font-size:.85rem;">Cobrar:</span>
                    <button class="btn btn--mini" @click="cobrar(p, 'contado')">Contado</button>
                    <button class="btn btn--mini btn--secundario" @click="cobrar(p, 'credito')">Crédito</button>
                </div>
                <div v-else-if="p.venta" class="mt-1">
                    <span class="badge" :class="p.venta.estado_pago === 'pagado' ? 'badge--exito' : 'badge--aviso'">
                        Venta #{{ p.venta.id }} · {{ p.venta.estado_pago }}
                    </span>
                </div>
            </article>
        </div>
        <Paginador :pagina="pagina" :paginas="paginas" :total="total" @cambiar="cargar" />
    </AppLayout>
</template>

<style scoped>
.detalle { list-style: none; padding: 0; margin: .5rem 0; font-size: .9rem; }
.select--mini { width: auto; }
.btn--mini { padding: .3rem .6rem; font-size: .85rem; }
.input--fecha { width: auto; padding: .35rem .5rem; }
</style>
