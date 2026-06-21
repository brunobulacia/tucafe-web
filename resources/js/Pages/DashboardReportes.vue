<script setup>
import { ref, onMounted } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';
import { precioBs } from '@/constants';

const { iniciar, autenticado, puede } = useAuth();
const datos = ref(null);
const descargando = ref(false);

async function cargar() {
    const { data } = await api.get('/reportes/resumen');
    datos.value = data;
}

async function descargarPdf() {
    descargando.value = true;
    try {
        const resp = await api.get('/reportes/pdf', { responseType: 'blob' });
        const url = URL.createObjectURL(resp.data);
        const a = document.createElement('a');
        a.href = url;
        a.download = `reporte-tucafe-${Date.now()}.pdf`;
        a.click();
        URL.revokeObjectURL(url);
    } finally {
        descargando.value = false;
    }
}

onMounted(async () => {
    await iniciar();
    if (!autenticado.value || !puede('reportes', 'ver')) { router.visit('/home'); return; }
    await cargar();
});
</script>

<template>
    <Head title="Reportes" />
    <AppLayout titulo="Reportes y Estadísticas">
        <div class="fila-entre">
            <span></span>
            <button class="btn fila" style="gap:.4rem;" :disabled="descargando" @click="descargarPdf">
                <Download :size="16" /> {{ descargando ? 'Generando…' : 'Exportar PDF' }}
            </button>
        </div>

        <template v-if="datos">
            <div class="grid-cards mt-2">
                <div class="card">
                    <div class="text-suave">Cuentas por cobrar</div>
                    <strong style="font-size:1.5rem; color:var(--color-aviso);">{{ precioBs(datos.cuentas_por_cobrar.monto) }}</strong>
                    <div class="text-suave">{{ datos.cuentas_por_cobrar.cantidad }} ventas pendientes</div>
                </div>
                <div class="card">
                    <div class="text-suave">Envíos entregados</div>
                    <strong style="font-size:1.5rem;">{{ datos.delivery.entregados }}</strong>
                </div>
                <div class="card">
                    <div class="text-suave">Logins exitosos</div>
                    <strong style="font-size:1.5rem;">{{ datos.acceso.logins.login_ok || 0 }}</strong>
                    <div class="text-suave">{{ datos.acceso.logins.login_fallido || 0 }} fallidos</div>
                </div>
            </div>

            <div class="grid-dos mt-4">
                <div class="card">
                    <h3>Ventas (últimos 7 días)</h3>
                    <table class="tabla">
                        <thead><tr><th>Día</th><th>Ventas</th><th>Monto</th></tr></thead>
                        <tbody>
                            <tr v-for="v in datos.ventas_por_dia" :key="v.dia">
                                <td>{{ v.dia }}</td><td>{{ v.cantidad }}</td><td>{{ precioBs(v.monto) }}</td>
                            </tr>
                            <tr v-if="!datos.ventas_por_dia.length"><td colspan="3" class="text-suave">Sin ventas.</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="card">
                    <h3>Productos más vendidos</h3>
                    <table class="tabla">
                        <thead><tr><th>Producto</th><th>Unid.</th><th>Ingreso</th></tr></thead>
                        <tbody>
                            <tr v-for="p in datos.productos_top" :key="p.nombre">
                                <td>{{ p.nombre }}</td><td>{{ p.unidades }}</td><td>{{ precioBs(p.ingreso) }}</td>
                            </tr>
                            <tr v-if="!datos.productos_top.length"><td colspan="3" class="text-suave">Sin datos.</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="card">
                    <h3>Uso de mesas</h3>
                    <ul class="lista">
                        <li v-for="(c, e) in datos.uso_mesas" :key="e" class="fila-entre">
                            <span style="text-transform:capitalize;">{{ e }}</span><strong>{{ c }}</strong>
                        </li>
                    </ul>
                </div>

                <div class="card">
                    <h3>Recursos más accedidos</h3>
                    <table class="tabla">
                        <thead><tr><th>Recurso</th><th>Accesos</th></tr></thead>
                        <tbody>
                            <tr v-for="r in datos.acceso.recursos_mas_accedidos" :key="r.recurso">
                                <td>{{ r.recurso }}</td><td>{{ r.cantidad }}</td>
                            </tr>
                            <tr v-if="!datos.acceso.recursos_mas_accedidos.length"><td colspan="2" class="text-suave">Sin registros.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>
    </AppLayout>
</template>

<style scoped>
.grid-dos { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; align-items: start; }
.lista { list-style: none; padding: 0; display: flex; flex-direction: column; gap: .4rem; }
@media (max-width: 820px) { .grid-dos { grid-template-columns: 1fr; } }
</style>
