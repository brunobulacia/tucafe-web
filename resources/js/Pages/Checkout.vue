<script setup>
import { ref, computed, onMounted } from 'vue';
import { Head, router, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';
import { useCarrito } from '@/composables/useCarrito';

const { iniciar, autenticado } = useAuth();
const { items, subtotal, aPayload, vaciar } = useCarrito();

const tipoServicio = ref('local');
const mesaId = ref('');
const mesasLibres = ref([]);
const delivery = ref({ direccion: '', referencia: '', telefono_contacto: '', nombre_receptor: '' });
const observacion = ref('');
const errores = ref({});
const errorGeneral = ref('');
const enviando = ref(false);

// Tarifa de envío del negocio (solo lectura: el backend la aplica igual en el servidor).
const costoEnvio = ref(0);
async function cargarConfig() {
    try {
        const { data } = await api.get('/config-publica');
        costoEnvio.value = Number(data.costo_envio || 0);
    } catch { /* si falla, el backend cobra igual la tarifa correcta */ }
}

const total = computed(() => subtotal.value + (tipoServicio.value === 'delivery' ? costoEnvio.value : 0));

function precio(n) { return `Bs ${Number(n).toFixed(2)}`; }

async function cargarMesas() {
    if (mesasLibres.value.length) return;
    try {
        const { data } = await api.get('/pedidos-mesas-libres');
        mesasLibres.value = data.filter((m) => m.estado === 'libre');
    } catch { /* sin acceso a mesas */ }
}

async function confirmar() {
    errores.value = {};
    errorGeneral.value = '';
    enviando.value = true;
    try {
        const payload = {
            tipo_servicio: tipoServicio.value,
            observacion: observacion.value || null,
            items: aPayload(),
        };
        if (tipoServicio.value === 'local') payload.mesa_id = mesaId.value;
        else payload.delivery = delivery.value;

        const { data } = await api.post('/pedidos', payload);
        vaciar();
        router.visit(`/mis-pedidos?nuevo=${data.id}`);
    } catch (e) {
        if (e.response?.status === 422) {
            // Errores por campo (ya en español); no mostramos el mensaje agregado de Laravel.
            errores.value = e.response.data.errors || {};
            errorGeneral.value = 'Revisá los datos marcados en rojo.';
        } else {
            errorGeneral.value = e.response?.data?.message || 'No se pudo confirmar el pedido.';
        }
    } finally {
        enviando.value = false;
    }
}

onMounted(async () => {
    await iniciar();
    if (!autenticado.value) { router.visit('/login'); return; }
    if (!items.value.length) { router.visit('/carrito'); return; }
    await Promise.all([cargarMesas(), cargarConfig()]);
});
</script>

<template>
    <Head title="Checkout" />
    <AppLayout titulo="Confirmar pedido">
        <div class="grid-dos">
            <div class="card">
                <h3>Tipo de servicio</h3>
                <p v-if="errorGeneral" class="alerta alerta--error">{{ errorGeneral }}</p>

                <div class="fila mt-1">
                    <label class="fila" style="gap:.4rem;">
                        <input v-model="tipoServicio" type="radio" value="local" @change="cargarMesas" /> En el local (mesa)
                    </label>
                    <label class="fila" style="gap:.4rem;">
                        <input v-model="tipoServicio" type="radio" value="delivery" /> Delivery
                    </label>
                </div>

                <!-- LOCAL -->
                <div v-if="tipoServicio === 'local'" class="campo mt-2">
                    <label class="label">Mesa</label>
                    <select v-model="mesaId" class="select">
                        <option value="" disabled>Seleccioná una mesa libre</option>
                        <option v-for="m in mesasLibres" :key="m.id" :value="m.id">Mesa {{ m.numero }} ({{ m.capacidad }} pers.)</option>
                    </select>
                    <p v-if="!mesasLibres.length" class="text-suave" style="font-size:.85rem; margin-top:.35rem;">
                        No hay mesas libres en este momento.
                    </p>
                    <p v-if="errores.mesa_id" class="error-text">{{ errores.mesa_id[0] }}</p>
                </div>

                <!-- DELIVERY -->
                <div v-else class="mt-2">
                    <div class="campo">
                        <label class="label">Dirección</label>
                        <input v-model="delivery.direccion" class="input" />
                        <p v-if="errores['delivery.direccion']" class="error-text">{{ errores['delivery.direccion'][0] }}</p>
                    </div>
                    <div class="campo">
                        <label class="label">Referencia</label>
                        <input v-model="delivery.referencia" class="input" />
                    </div>
                    <div class="fila" style="gap:.75rem; align-items:flex-start;">
                        <div class="campo" style="flex:1;">
                            <label class="label">Teléfono de contacto</label>
                            <input v-model="delivery.telefono_contacto" class="input" />
                            <p v-if="errores['delivery.telefono_contacto']" class="error-text">{{ errores['delivery.telefono_contacto'][0] }}</p>
                        </div>
                        <div class="campo" style="flex:1;">
                            <label class="label">Recibe</label>
                            <input v-model="delivery.nombre_receptor" class="input" />
                        </div>
                    </div>
                </div>

                <div class="campo mt-1">
                    <label class="label">Observación general</label>
                    <input v-model="observacion" class="input" />
                </div>
            </div>

            <!-- Resumen -->
            <div class="card">
                <h3>Resumen</h3>
                <ul class="resumen">
                    <li v-for="i in items" :key="i.producto_id" class="fila-entre">
                        <span>{{ i.cantidad }}× {{ i.nombre }}</span>
                        <span>{{ precio(i.precio * i.cantidad) }}</span>
                    </li>
                </ul>
                <hr />
                <div class="fila-entre"><span>Subtotal</span><strong>{{ precio(subtotal) }}</strong></div>
                <div v-if="tipoServicio === 'delivery'" class="fila-entre mt-1">
                    <span>Costo de envío</span>
                    <strong>{{ precio(costoEnvio) }}</strong>
                </div>
                <div class="fila-entre mt-2" style="font-size:1.2rem;">
                    <strong>Total</strong><strong>{{ precio(total) }}</strong>
                </div>
                <button class="btn btn--bloque mt-2" :disabled="enviando" @click="confirmar">
                    {{ enviando ? 'Confirmando…' : 'Confirmar pedido' }}
                </button>
                <Link href="/carrito" class="btn btn--secundario btn--bloque mt-1">Volver al carrito</Link>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.grid-dos { display: grid; grid-template-columns: 1fr 380px; gap: 1.25rem; align-items: start; }
.resumen { list-style: none; padding: 0; margin: .5rem 0; display: flex; flex-direction: column; gap: .35rem; }
@media (max-width: 820px) { .grid-dos { grid-template-columns: 1fr; } }
</style>
