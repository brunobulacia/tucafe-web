<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Check, QrCode } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';
import { useConfirm, useToast } from '@/composables/useUI';
import { precioBs, fechaLocal } from '@/constants';

const { iniciar, autenticado } = useAuth();
const { confirmar } = useConfirm();
const toast = useToast();

const ventas = ref([]);
const metodos = ref([]);
const planes = ref({});            // venta_id -> plan
const nuevoMetodo = ref({ tipo: 'qr', etiqueta: '' });
const mensaje = ref('');

// Modal de QR
const qr = ref(null);              // { referencia, qr_base64, monto, pago_id, simulado }

async function cargar() {
    const [v, m] = await Promise.all([api.get('/mis-ventas'), api.get('/metodos-pago')]);
    ventas.value = v.data;
    metodos.value = m.data;
    // Cargar planes de ventas a crédito.
    for (const venta of ventas.value.filter((x) => x.tipo === 'credito')) {
        const { data } = await api.get(`/ventas/${venta.id}/plan`);
        planes.value[venta.id] = data;
    }
}

async function agregarMetodo() {
    try {
        await api.post('/metodos-pago', nuevoMetodo.value);
        nuevoMetodo.value = { tipo: 'qr', etiqueta: '' };
        await cargar();
        mensaje.value = 'Método guardado.';
    } catch (e) {
        mensaje.value = e.response?.data?.message || 'No se pudo guardar el método.';
    }
}
async function eliminarMetodo(m) {
    await api.delete(`/metodos-pago/${m.id}`);
    await cargar();
}

// Polling: mientras el QR está abierto, consulta el estado del pago (que el callback
// actualiza) y cierra el modal solo cuando se confirma.
let pollTimer = null;
function iniciarPolling(pagoId) {
    detenerPolling();
    pollTimer = setInterval(async () => {
        try {
            const { data } = await api.get(`/pagos/${pagoId}/estado`);
            if (data.estado === 'confirmado') {
                detenerPolling();
                qr.value = null;
                await cargar();
                toast.exito('¡Pago confirmado!');
            } else if (data.estado === 'rechazado') {
                detenerPolling();
                toast.error('El pago fue rechazado.');
            }
        } catch { /* reintenta en el próximo tick */ }
    }, 3500);
}
function detenerPolling() {
    if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
}
function cerrarQr() {
    detenerPolling();
    qr.value = null;
}

async function pagarVenta(v) {
    const { data } = await api.post(`/ventas/${v.id}/cobrar`, {});
    qr.value = data;
    iniciarPolling(data.pago_id);
}
async function crearPlan(v) {
    const ok = await confirmar({
        titulo: 'Pagar a crédito',
        mensaje: 'Se generará un plan en 2 cuotas del 50% cada una. ¿Confirmás?',
        confirmarTexto: 'Crear plan',
    });
    if (!ok) return;
    try {
        await api.post(`/ventas/${v.id}/plan`, {});
        await cargar();
        mensaje.value = 'Plan de 2 cuotas (50% c/u) creado.';
    } catch (e) {
        mensaje.value = e.response?.data?.message || 'No se pudo crear el plan.';
    }
}
async function pagarCuota(cuota) {
    const { data } = await api.post(`/cuotas/${cuota.id}/cobrar`, {});
    qr.value = data;
    iniciarPolling(data.pago_id);
}

// Demo: confirmar el pago como si PagoFácil llamara al callback.
async function confirmarSimulado() {
    if (!qr.value?.pago_id) return;
    try {
        await api.post(`/pagos/${qr.value.pago_id}/simular-confirmacion`, {});
        cerrarQr();
        await cargar();
        toast.exito('¡Pago confirmado!');
    } catch (e) {
        mensaje.value = e.response?.data?.message || 'No se pudo confirmar.';
    }
}

// Real: consultar a PagoFácil si el QR ya fue pagado (query-transaction).
const verificando = ref(false);
async function verificarPago() {
    if (!qr.value?.pago_id) return;
    verificando.value = true;
    try {
        const { data } = await api.post(`/pagos/${qr.value.pago_id}/verificar`, {});
        if (data.estado === 'confirmado') {
            cerrarQr();
            await cargar();
            toast.exito('¡Pago confirmado!');
        } else {
            mensaje.value = 'El pago todavía no figura como pagado. Escaneá el QR y volvé a verificar.';
        }
    } catch (e) {
        mensaje.value = e.response?.data?.message || 'No se pudo verificar el pago.';
    } finally {
        verificando.value = false;
    }
}

onMounted(async () => {
    await iniciar();
    if (!autenticado.value) { router.visit('/login'); return; }
    await cargar();
});
onUnmounted(detenerPolling);
</script>

<template>
    <Head title="Mis pagos" />
    <AppLayout titulo="Mis pagos">
        <p v-if="mensaje" class="alerta alerta--exito" role="status">{{ mensaje }}</p>

        <!-- Métodos de pago -->
        <section class="card">
            <h3>Métodos de pago</h3>
            <p class="text-suave" style="font-size:.85rem;">Elegí cómo preferís pagar tus pedidos.</p>
            <div class="fila" style="flex-wrap:wrap; gap:.5rem; align-items:flex-end;">
                <div class="campo" style="margin:0;">
                    <label class="label">Tipo</label>
                    <select v-model="nuevoMetodo.tipo" class="select select--mini">
                        <option value="efectivo">Efectivo</option>
                        <option value="qr">QR</option>
                    </select>
                </div>
                <div class="campo" style="margin:0;">
                    <label class="label">Etiqueta</label>
                    <input v-model="nuevoMetodo.etiqueta" class="input" placeholder="Ej. Mi billetera QR" />
                </div>
                <button class="btn" @click="agregarMetodo">Agregar</button>
            </div>
            <ul class="metodos mt-2">
                <li v-for="m in metodos" :key="m.id" class="fila-entre">
                    <span><span class="badge">{{ m.tipo }}</span> {{ m.etiqueta }}</span>
                    <button class="btn btn--mini btn--secundario" @click="eliminarMetodo(m)">Quitar</button>
                </li>
                <li v-if="!metodos.length" class="text-suave">Sin métodos guardados.</li>
            </ul>
        </section>

        <!-- Ventas / deudas -->
        <h2 class="mt-4">Mis compras</h2>
        <p v-if="!ventas.length" class="card text-suave">Todavía no tenés ventas registradas.</p>

        <article v-for="v in ventas" :key="v.id" class="card mt-2">
            <div class="fila-entre">
                <strong>Venta #{{ v.id }} · {{ v.tipo }}</strong>
                <span class="badge" :class="v.estado_pago === 'pagado' ? 'badge--exito' : 'badge--aviso'">{{ v.estado_pago }}</span>
            </div>
            <p class="text-suave">Total: {{ precioBs(v.total) }}</p>

            <!-- Contado pendiente -->
            <div v-if="v.tipo === 'contado' && v.estado_pago === 'pendiente'">
                <button class="btn fila" style="gap:.4rem;" @click="pagarVenta(v)"><QrCode :size="16" /> Pagar con QR</button>
            </div>

            <!-- Crédito -->
            <div v-else-if="v.tipo === 'credito'">
                <div v-if="!planes[v.id]">
                    <button class="btn" @click="crearPlan(v)">Pagar a crédito (2 cuotas del 50%)</button>
                </div>
                <div v-else>
                    <p class="text-suave">Plan de {{ planes[v.id].numero_cuotas }} cuotas · saldo {{ precioBs(planes[v.id].saldo) }} · {{ planes[v.id].estado }}</p>
                    <table class="tabla">
                        <thead><tr><th>Cuota</th><th>Vence</th><th>Monto</th><th>Estado</th><th></th></tr></thead>
                        <tbody>
                            <tr v-for="c in planes[v.id].cuotas" :key="c.id">
                                <td>{{ c.numero }}</td>
                                <td>{{ fechaLocal(c.fecha_vencimiento) }}</td>
                                <td>{{ precioBs(c.monto) }}</td>
                                <td><span class="badge" :class="c.estado === 'pagada' ? 'badge--exito' : 'badge--aviso'">{{ c.estado }}</span></td>
                                <td><button v-if="c.estado !== 'pagada'" class="btn btn--mini" @click="pagarCuota(c)">Pagar</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </article>

        <!-- Modal QR -->
        <div v-if="qr" class="modal" @click.self="cerrarQr">
            <div class="modal__caja card">
                <h3>Escaneá para pagar</h3>
                <p class="text-suave">Monto: <strong>{{ precioBs(qr.monto) }}</strong> · ref {{ qr.referencia }}</p>
                <p class="text-suave" style="font-size:.8rem;">Esperando confirmación automática…</p>
                <img v-if="qr.qr_base64" :src="qr.qr_base64" alt="Código QR de pago" class="qr" />
                <p v-else class="alerta alerta--error" style="font-size:.85rem;">
                    No se pudo generar el QR. Revisá las credenciales de PagoFácil.
                </p>
                <p v-if="qr.simulado" class="alerta alerta--aviso" style="font-size:.85rem;">
                    Modo demostración: PagoFácil no está conectado. Usá el botón para simular la confirmación.
                </p>
                <p v-else class="text-suave" style="font-size:.85rem;">
                    Escaneá el QR con tu app bancaria. Se confirma solo (callback) o tocá "Verificar pago".
                </p>
                <div class="fila mt-2">
                    <button v-if="qr.simulado" class="btn fila" style="gap:.4rem;" @click="confirmarSimulado"><Check :size="16" /> Simular pago confirmado</button>
                    <button v-else class="btn fila" style="gap:.4rem;" :disabled="verificando" @click="verificarPago"><Check :size="16" /> {{ verificando ? 'Verificando…' : 'Verificar pago' }}</button>
                    <button class="btn btn--secundario" @click="cerrarQr">Cerrar</button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.select--mini { width: auto; }
.btn--mini { padding: .3rem .6rem; font-size: .85rem; }
.metodos { list-style: none; padding: 0; display: flex; flex-direction: column; gap: .5rem; }
.modal { position: fixed; inset: 0; background: rgba(0,0,0,.5); display: flex; align-items: center; justify-content: center; z-index: 50; padding: 1rem; }
.modal__caja { max-width: 360px; width: 100%; text-align: center; }
.qr { width: 200px; height: 200px; margin: 1rem auto; border: 1px solid var(--color-borde); border-radius: var(--radio-sm); }
</style>
