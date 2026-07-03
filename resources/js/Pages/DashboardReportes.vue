<script setup>
import { ref, onMounted, onUnmounted, nextTick } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import Chart from 'chart.js/auto';
import AppLayout from '@/Layouts/AppLayout.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';
import { precioBs, fechaLocal } from '@/constants';

const { iniciar, autenticado, puede } = useAuth();
const datos = ref(null);
const descargando = ref(false);
const dias = ref(7);

const canvasVentas = ref(null);
const canvasTop = ref(null);
let chartVentas = null;
let chartTop = null;

// Colores desde las variables CSS del tema activo (los 4 temas funcionan).
function css(nombre) {
    return getComputedStyle(document.documentElement).getPropertyValue(nombre).trim();
}
const PALETA_DONA = ['#e8722c', '#0d9488', '#f4a935', '#7c5cbf', '#3b82c4', '#c94f7c', '#5ba85b', '#8a6d4f', '#5f6c7b', '#d96459'];

function dibujarGraficos() {
    if (!datos.value) return;
    const texto = css('--color-texto-suave') || '#666';
    const borde = css('--color-borde') || '#ddd';
    const primario = css('--color-primario') || '#e8722c';

    chartVentas?.destroy();
    chartTop?.destroy();

    if (canvasVentas.value) {
        const filas = datos.value.ventas_por_dia;
        chartVentas = new Chart(canvasVentas.value, {
            type: 'bar',
            data: {
                labels: filas.map((v) => fechaLocal(v.dia)),
                datasets: [{
                    label: 'Monto (Bs)',
                    data: filas.map((v) => v.monto),
                    backgroundColor: primario,
                    borderRadius: 6,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (c) => ` ${precioBs(c.parsed.y)} · ${filas[c.dataIndex].cantidad} venta(s)`,
                        },
                    },
                },
                scales: {
                    x: { ticks: { color: texto }, grid: { display: false } },
                    y: { ticks: { color: texto }, grid: { color: borde }, beginAtZero: true },
                },
            },
        });
    }

    if (canvasTop.value) {
        const top = datos.value.productos_top.slice(0, 8);
        chartTop = new Chart(canvasTop.value, {
            type: 'doughnut',
            data: {
                labels: top.map((p) => p.nombre),
                datasets: [{
                    data: top.map((p) => p.unidades),
                    backgroundColor: PALETA_DONA.slice(0, top.length),
                    borderWidth: 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right', labels: { color: texto, boxWidth: 14 } },
                    tooltip: { callbacks: { label: (c) => ` ${c.parsed} unid.` } },
                },
            },
        });
    }
}

async function cargar() {
    const { data } = await api.get('/reportes/resumen', { params: { dias: dias.value } });
    datos.value = data;
    await nextTick();
    dibujarGraficos();
}

async function descargarPdf() {
    descargando.value = true;
    try {
        const resp = await api.get('/reportes/pdf', { responseType: 'blob', params: { dias: dias.value } });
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
onUnmounted(() => {
    chartVentas?.destroy();
    chartTop?.destroy();
});
</script>

<template>
    <Head title="Reportes" />
    <AppLayout titulo="Reportes y Estadísticas">
        <div class="fila-entre" style="flex-wrap:wrap; gap:.75rem;">
            <div class="fila" style="gap:.5rem;">
                <label class="label" for="rango" style="margin:0;">Rango</label>
                <select id="rango" v-model.number="dias" class="select" style="width:auto;" @change="cargar">
                    <option :value="7">Últimos 7 días</option>
                    <option :value="30">Últimos 30 días</option>
                    <option :value="90">Últimos 90 días</option>
                </select>
            </div>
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
                    <h3>Ventas (últimos {{ datos.dias }} días)</h3>
                    <div class="grafico">
                        <canvas ref="canvasVentas" role="img" aria-label="Gráfico de barras: monto de ventas por día"></canvas>
                        <p v-if="!datos.ventas_por_dia.length" class="text-suave grafico__vacio">Sin ventas en el rango.</p>
                    </div>
                    <details class="mt-1">
                        <summary class="text-suave" style="cursor:pointer;">Ver tabla</summary>
                        <table class="tabla mt-1">
                            <thead><tr><th>Día</th><th>Ventas</th><th>Monto</th></tr></thead>
                            <tbody>
                                <tr v-for="v in datos.ventas_por_dia" :key="v.dia">
                                    <td>{{ fechaLocal(v.dia) }}</td><td>{{ v.cantidad }}</td><td>{{ precioBs(v.monto) }}</td>
                                </tr>
                                <tr v-if="!datos.ventas_por_dia.length"><td colspan="3" class="text-suave">Sin ventas.</td></tr>
                            </tbody>
                        </table>
                    </details>
                </div>

                <div class="card">
                    <h3>Productos más vendidos</h3>
                    <div class="grafico">
                        <canvas ref="canvasTop" role="img" aria-label="Gráfico de dona: unidades vendidas por producto"></canvas>
                        <p v-if="!datos.productos_top.length" class="text-suave grafico__vacio">Sin datos en el rango.</p>
                    </div>
                    <details class="mt-1">
                        <summary class="text-suave" style="cursor:pointer;">Ver tabla</summary>
                        <table class="tabla mt-1">
                            <thead><tr><th>Producto</th><th>Unid.</th><th>Ingreso</th></tr></thead>
                            <tbody>
                                <tr v-for="p in datos.productos_top" :key="p.nombre">
                                    <td>{{ p.nombre }}</td><td>{{ p.unidades }}</td><td>{{ precioBs(p.ingreso) }}</td>
                                </tr>
                                <tr v-if="!datos.productos_top.length"><td colspan="3" class="text-suave">Sin datos.</td></tr>
                            </tbody>
                        </table>
                    </details>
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

.grafico { position: relative; height: 230px; }
.grafico__vacio {
    position: absolute; inset: 0;
    display: flex; align-items: center; justify-content: center; margin: 0;
}
</style>
