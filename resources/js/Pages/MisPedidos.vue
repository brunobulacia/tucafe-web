<script setup>
import { ref, onMounted } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Bike, UtensilsCrossed } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';
import { useConfirm, useToast } from '@/composables/useUI';
import { precioBs, fechaLocal } from '@/constants';

const { iniciar, autenticado } = useAuth();
const { confirmar } = useConfirm();
const toast = useToast();
const pedidos = ref([]);
const cargando = ref(true);
const nuevoId = Number(new URLSearchParams(window.location.search).get('nuevo')) || null;

async function cargar() {
    cargando.value = true;
    try {
        const { data } = await api.get('/pedidos');
        pedidos.value = data;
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

const claseEstado = (e) => ({
    pendiente: 'badge--aviso', en_preparacion: 'badge--aviso',
    listo: 'badge--exito', entregado: 'badge--exito', cancelado: 'badge--error',
}[e] || '');

onMounted(async () => {
    await iniciar();
    if (!autenticado.value) { router.visit('/login'); return; }
    await cargar();
});
</script>

<template>
    <Head title="Mis pedidos" />
    <AppLayout titulo="Mis pedidos">
        <p v-if="nuevoId" class="alerta alerta--exito">¡Pedido #{{ nuevoId }} creado! Te avisaremos cuando esté listo.</p>
        <p v-if="cargando" class="text-suave">Cargando…</p>

        <div v-else-if="!pedidos.length" class="card text-suave">
            Todavía no tenés pedidos. <Link href="/catalogo">Hacé tu primer pedido</Link>.
        </div>

        <div v-else class="pila">
            <article v-for="p in pedidos" :key="p.id" class="card">
                <div class="fila-entre">
                    <strong>Pedido #{{ p.id }}</strong>
                    <span class="badge" :class="claseEstado(p.estado)">{{ p.estado.replace('_', ' ') }}</span>
                </div>
                <p class="text-suave fila" style="gap:.4rem;">
                    <template v-if="p.tipo_servicio === 'delivery'"><Bike :size="16" /> Delivery</template>
                    <template v-else><UtensilsCrossed :size="16" /> Mesa {{ p.mesa }}</template>
                    · {{ fechaLocal(p.creado) }}
                </p>
                <ul class="detalle">
                    <li v-for="(d, idx) in p.detalles" :key="idx" class="fila-entre">
                        <span>{{ d.cantidad }}× {{ d.producto }}<small v-if="d.observacion" class="text-suave"> — {{ d.observacion }}</small></span>
                        <span>{{ precioBs(d.subtotal) }}</span>
                    </li>
                </ul>
                <div v-if="p.delivery" class="text-suave">Envío: {{ precioBs(p.delivery.costo_envio) }} · {{ p.delivery.direccion }} · <em>{{ p.delivery.estado }}</em></div>
                <div class="fila-entre mt-1">
                    <strong>Total: {{ precioBs(p.total) }}</strong>
                    <button v-if="['pendiente','en_preparacion'].includes(p.estado)" class="btn btn--mini btn--secundario" @click="cancelar(p)">Cancelar</button>
                </div>
            </article>
        </div>
    </AppLayout>
</template>

<style scoped>
.detalle { list-style: none; padding: 0; margin: .5rem 0; display: flex; flex-direction: column; gap: .25rem; }
.btn--mini { padding: .3rem .6rem; font-size: .85rem; }
</style>
