<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Bike, UtensilsCrossed, Play, Check, PartyPopper } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';
import { fechaLocal } from '@/constants';

const { iniciar, autenticado, puede } = useAuth();
const cola = ref([]);
const cargando = ref(true);
let timer = null;

async function cargar() {
    try {
        const { data } = await api.get('/cocina/cola');
        cola.value = data;
    } finally {
        cargando.value = false;
    }
}

async function iniciarPrep(p) {
    await api.patch(`/cocina/${p.id}/iniciar`);
    await cargar();
}
async function marcarListo(p) {
    const { data } = await api.patch(`/cocina/${p.id}/listo`);
    await cargar();
    if (data.message) flash.value = data.message;
}

const flash = ref('');

onMounted(async () => {
    await iniciar();
    if (!autenticado.value || !puede('cocina', 'ver')) { router.visit('/home'); return; }
    await cargar();
    timer = setInterval(cargar, 15000); // refresco de la cola
});
onUnmounted(() => clearInterval(timer));
</script>

<template>
    <Head title="Cocina" />
    <AppLayout titulo="Cola de Cocina">
        <p v-if="flash" class="alerta alerta--exito" role="status">{{ flash }}</p>
        <p v-if="cargando" class="text-suave">Cargando…</p>
        <p v-else-if="!cola.length" class="card text-suave fila" style="gap:.5rem;"><PartyPopper :size="18" /> No hay pedidos pendientes.</p>

        <div v-else class="grid-cards mt-2">
            <article v-for="p in cola" :key="p.id" class="card comanda" :class="`comanda--${p.estado}`">
                <div class="fila-entre">
                    <strong>#{{ p.id }}</strong>
                    <span class="badge fila" style="gap:.3rem;">
                        <template v-if="p.tipo_servicio === 'delivery'"><Bike :size="14" /> Delivery</template>
                        <template v-else><UtensilsCrossed :size="14" /> Mesa {{ p.mesa }}</template>
                    </span>
                </div>
                <ul class="items">
                    <li v-for="(i, idx) in p.items" :key="idx">
                        <strong>{{ i.cantidad }}×</strong> {{ i.producto }}
                        <small v-if="i.observacion" class="text-suave">— {{ i.observacion }}</small>
                    </li>
                </ul>
                <div class="mt-1">
                    <button v-if="p.estado === 'pendiente'" class="btn btn--bloque fila" style="gap:.4rem; justify-content:center;" @click="iniciarPrep(p)"><Play :size="16" /> Iniciar preparación</button>
                    <button v-else class="btn btn--bloque fila" style="gap:.4rem; justify-content:center;" @click="marcarListo(p)"><Check :size="16" /> Marcar listo</button>
                </div>
                <p class="text-suave mt-1" style="font-size:.8rem;">{{ p.estado.replace('_',' ') }} · {{ fechaLocal(p.creado) }}</p>
            </article>
        </div>
    </AppLayout>
</template>

<style scoped>
.comanda { border-top: 5px solid var(--color-aviso); }
.comanda--en_preparacion { border-top-color: var(--color-info); }
.items { list-style: none; padding: 0; margin: .5rem 0; display: flex; flex-direction: column; gap: .3rem; }
</style>
