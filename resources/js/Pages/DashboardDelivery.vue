<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { MapPin, Phone, Bike } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';
import { precioBs } from '@/constants';

const { iniciar, autenticado, puede } = useAuth();
const envios = ref([]);
const mensaje = ref('');
let timer = null;

async function cargar() {
    const { data } = await api.get('/delivery');
    envios.value = data;
}
async function accion(d, ruta, body) {
    try {
        await api.patch(`/delivery/${d.id}/${ruta}`, body || {});
        await cargar();
    } catch (e) {
        mensaje.value = e.response?.data?.message || 'No se pudo actualizar.';
    }
}
async function fallar(d) {
    const motivo = prompt('Motivo de la entrega fallida:');
    if (!motivo) return;
    await accion(d, 'fallido', { motivo });
}

const claseEstado = (e) => ({
    pendiente: 'badge--aviso', asignado: 'badge--aviso', en_camino: 'badge--aviso',
    entregado: 'badge--exito', fallido: 'badge--error', cancelado: 'badge--error',
}[e] || '');

onMounted(async () => {
    await iniciar();
    if (!autenticado.value || !puede('delivery', 'ver')) { router.visit('/home'); return; }
    await cargar();
    timer = setInterval(cargar, 15000);
});
onUnmounted(() => clearInterval(timer));
</script>

<template>
    <Head title="Delivery" />
    <AppLayout titulo="Despacho de Delivery">
        <p v-if="mensaje" class="alerta alerta--error" role="status">{{ mensaje }}</p>
        <p v-if="!envios.length" class="card text-suave">No hay envíos por ahora.</p>

        <div class="grid-cards mt-2">
            <article v-for="d in envios" :key="d.id" class="card">
                <div class="fila-entre">
                    <strong>Envío #{{ d.id }} (pedido #{{ d.pedido_id }})</strong>
                    <span class="badge" :class="claseEstado(d.estado)">{{ d.estado.replace('_',' ') }}</span>
                </div>
                <p class="fila" style="gap:.4rem; align-items:flex-start;"><MapPin :size="16" style="margin-top:.2rem;" /> <span>{{ d.direccion }}<br><small class="text-suave">{{ d.referencia }}</small></span></p>
                <p class="text-suave fila" style="gap:.4rem;"><Phone :size="15" /> {{ d.telefono_contacto }} · {{ d.cliente }}</p>
                <p class="text-suave fila" style="gap:.4rem;">Envío: {{ precioBs(d.costo_envio) }} <span v-if="d.repartidor" class="fila" style="gap:.3rem;">· <Bike :size="15" /> {{ d.repartidor }}</span></p>
                <p v-if="d.motivo_fallo" class="error-text">Fallo: {{ d.motivo_fallo }}</p>

                <div class="fila mt-1" style="gap:.4rem; flex-wrap:wrap;">
                    <button v-if="puede('delivery','editar') && d.estado === 'pendiente'" class="btn btn--mini" @click="accion(d, 'tomar')">Tomar</button>
                    <button v-if="puede('delivery','editar') && d.estado === 'asignado'" class="btn btn--mini" @click="accion(d, 'en-camino')">En camino</button>
                    <button v-if="puede('delivery','editar') && d.estado === 'en_camino'" class="btn btn--mini" @click="accion(d, 'entregado')">Entregado</button>
                    <button v-if="puede('delivery','editar') && ['asignado','en_camino'].includes(d.estado)" class="btn btn--mini btn--secundario" @click="fallar(d)">Fallido</button>
                </div>
            </article>
        </div>
    </AppLayout>
</template>

<style scoped>
.btn--mini { padding: .3rem .6rem; font-size: .85rem; }
</style>
