<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Bike, UtensilsCrossed, Route, Check, X } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import Paginador from '@/Components/Paginador.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';
import { useConfirm, useToast } from '@/composables/useUI';
import { precioBs, fechaLocal } from '@/constants';

const { iniciar, autenticado } = useAuth();
const { confirmar } = useConfirm();
const toast = useToast();
const pedidos = ref([]);
const pagina = ref(1);
const paginas = ref(1);
const total = ref(0);
const cargando = ref(true);
const nuevoId = Number(new URLSearchParams(window.location.search).get('nuevo')) || null;

// El modo silencioso refresca sin parpadear "Cargando…" (lo usa el polling).
async function cargar(pag = 1, silencioso = false) {
    if (!silencioso) cargando.value = true;
    try {
        const { data } = await api.get('/pedidos', { params: { page: pag } });
        pedidos.value = data.data;
        pagina.value = data.pagina;
        paginas.value = data.paginas;
        total.value = data.total;
        // Si el seguimiento está abierto, refrescar ese pedido en el modal.
        if (pedidoSeg.value) {
            pedidoSeg.value = pedidos.value.find((p) => p.id === pedidoSeg.value.id) ?? pedidoSeg.value;
        }
    } finally {
        if (!silencioso) cargando.value = false;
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
        await cargar(pagina.value);
    } catch (e) {
        toast.error(e.response?.data?.message || 'No se pudo cancelar.');
    }
}

const claseEstado = (e) => ({
    pendiente: 'badge--aviso', en_preparacion: 'badge--aviso',
    listo: 'badge--exito', entregado: 'badge--exito', cancelado: 'badge--error',
}[e] || '');

/* ---------------- Seguimiento por estados ---------------- */
const pedidoSeg = ref(null);

function pasosDe(p) {
    const base = [
        { titulo: 'Pedido recibido', hora: p.creado },
        { titulo: 'En preparación', hora: null },
        { titulo: 'Listo', hora: null },
    ];
    if (p.tipo_servicio === 'delivery') {
        return [
            ...base,
            { titulo: 'Repartidor asignado', hora: p.delivery?.asignado_en },
            { titulo: 'En camino', hora: null },
            { titulo: 'Entregado', hora: p.delivery?.entregado_en },
        ];
    }
    return [...base, { titulo: 'Entregado', hora: null }];
}

// Índice del paso alcanzado (los anteriores se muestran tildados).
function indiceActual(p) {
    const n = pasosDe(p).length;
    if (p.estado === 'entregado') return n - 1;
    let idx = { pendiente: 0, en_preparacion: 1, listo: 2 }[p.estado] ?? 0;
    if (p.tipo_servicio === 'delivery') {
        const d = p.delivery?.estado;
        if (d === 'asignado') idx = 3;
        else if (d === 'en_camino') idx = 4;
        else if (d === 'entregado') idx = 5;
    }
    return Math.min(idx, n - 1);
}

function completado(p, i) {
    const idx = indiceActual(p);
    return i < idx || (i === idx && p.estado === 'entregado');
}

// Polling cada 15 s (igual que cocina y delivery), sin parpadeo.
let timer = null;

function teclaEscape(e) {
    if (e.key === 'Escape') pedidoSeg.value = null;
}

onMounted(async () => {
    document.addEventListener('keydown', teclaEscape);
    await iniciar();
    if (!autenticado.value) { router.visit('/login'); return; }
    await cargar();
    timer = setInterval(() => cargar(pagina.value, true), 15000);
});
onUnmounted(() => {
    clearInterval(timer);
    document.removeEventListener('keydown', teclaEscape);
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
                    <div class="fila" style="gap:.4rem;">
                        <button v-if="p.estado !== 'cancelado'" class="btn btn--mini btn--secundario fila" style="gap:.35rem;" @click="pedidoSeg = p">
                            <Route :size="14" /> Seguimiento
                        </button>
                        <button v-if="['pendiente','en_preparacion'].includes(p.estado)" class="btn btn--mini btn--secundario" @click="cancelar(p)">Cancelar</button>
                    </div>
                </div>
            </article>
        </div>
        <Paginador :pagina="pagina" :paginas="paginas" :total="total" @cambiar="cargar" />

        <!-- Modal de seguimiento por estados -->
        <Transition name="modal">
            <div v-if="pedidoSeg" class="modal-overlay" @click.self="pedidoSeg = null">
                <div class="modal-seg" role="dialog" aria-modal="true" :aria-label="`Seguimiento del pedido #${pedidoSeg.id}`">
                    <div class="fila-entre">
                        <h3 style="margin:0;">Seguimiento · Pedido #{{ pedidoSeg.id }}</h3>
                        <button class="btn btn--mini btn--secundario" aria-label="Cerrar" @click="pedidoSeg = null"><X :size="16" /></button>
                    </div>

                    <p v-if="pedidoSeg.delivery?.estado === 'fallido'" class="alerta alerta--error mt-1">
                        La entrega falló. El local se va a contactar con vos.
                    </p>

                    <ol class="pasos mt-2">
                        <li v-for="(paso, i) in pasosDe(pedidoSeg)" :key="i" class="paso"
                            :class="{ 'paso--hecho': completado(pedidoSeg, i), 'paso--actual': i === indiceActual(pedidoSeg) && !completado(pedidoSeg, i) }">
                            <span class="paso__punto" aria-hidden="true">
                                <Check v-if="completado(pedidoSeg, i)" :size="12" :stroke-width="3" />
                            </span>
                            <div class="paso__info">
                                <strong>{{ paso.titulo }}</strong>
                                <div v-if="paso.hora" class="text-suave" style="font-size:.82rem;">{{ fechaLocal(paso.hora) }}</div>
                            </div>
                        </li>
                    </ol>

                    <div v-if="pedidoSeg.delivery" class="text-suave mt-1" style="font-size:.9rem;">
                        <div v-if="pedidoSeg.delivery.repartidor" class="fila" style="gap:.4rem;"><Bike :size="15" /> Repartidor: <strong>{{ pedidoSeg.delivery.repartidor }}</strong></div>
                        <div>Entrega en: {{ pedidoSeg.delivery.direccion }}</div>
                    </div>

                    <p class="text-suave mt-2" style="font-size:.8rem;">Se actualiza automáticamente cada 15 segundos.</p>
                </div>
            </div>
        </Transition>
    </AppLayout>
</template>

<style scoped>
.detalle { list-style: none; padding: 0; margin: .5rem 0; display: flex; flex-direction: column; gap: .25rem; }
.btn--mini { padding: .3rem .6rem; font-size: .85rem; }

.modal-overlay {
    position: fixed; inset: 0; z-index: 120;
    background: rgba(0, 0, 0, 0.45);
    display: flex; align-items: center; justify-content: center; padding: 1rem;
}
.modal-seg {
    background: var(--color-superficie); color: var(--color-texto);
    border: 1px solid var(--color-borde); border-radius: var(--radio);
    box-shadow: var(--sombra-fuerte); padding: 1.5rem;
    width: 100%; max-width: 420px; max-height: 92vh; overflow-y: auto;
}
.modal-enter-active, .modal-leave-active { transition: opacity .2s ease; }
.modal-enter-active .modal-seg, .modal-leave-active .modal-seg { transition: transform .2s ease; }
.modal-enter-from, .modal-leave-to { opacity: 0; }
.modal-enter-from .modal-seg, .modal-leave-to .modal-seg { transform: scale(.94); }

/* Línea de tiempo vertical */
.pasos { list-style: none; margin: 0; padding: 0; }
.paso { display: flex; gap: .8rem; position: relative; padding-bottom: 1.15rem; }
.paso:last-child { padding-bottom: 0; }
.paso::before {
    content: ''; position: absolute; left: 10px; top: 22px; bottom: 0; width: 2px;
    background: var(--color-borde);
}
.paso:last-child::before { display: none; }
.paso__punto {
    width: 22px; height: 22px; flex-shrink: 0; z-index: 1;
    display: inline-flex; align-items: center; justify-content: center;
    border-radius: 50%; border: 2px solid var(--color-borde);
    background: var(--color-superficie); color: #fff;
}
.paso--hecho .paso__punto { background: var(--color-primario); border-color: var(--color-primario); color: var(--color-primario-texto); }
.paso--hecho::before { background: var(--color-primario); }
.paso--actual .paso__punto { border-color: var(--color-primario); animation: pulso 1.6s infinite; }
.paso--actual .paso__info strong { color: var(--color-primario); }
.paso__info { padding-top: 1px; }
.paso:not(.paso--hecho):not(.paso--actual) .paso__info { color: var(--color-texto-suave); }

@keyframes pulso {
    0%, 100% { box-shadow: 0 0 0 0 color-mix(in srgb, var(--color-primario) 45%, transparent); }
    50% { box-shadow: 0 0 0 6px transparent; }
}
@media (prefers-reduced-motion: reduce) { .paso--actual .paso__punto { animation: none; } }
</style>
