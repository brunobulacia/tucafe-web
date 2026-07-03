<script setup>
import { ref, computed, onMounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { Coffee, Plus, Minus, Trash2, ShoppingCart, Search } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import api from '@/composables/useApi';
import { useCarrito } from '@/composables/useCarrito';

const props = defineProps({
    q: { type: String, default: '' },
});

const { agregar, cambiarCantidad, quitar, cantidadDe, cantidadTotal } = useCarrito();

const categorias = ref([]);
const cargando = ref(true);
const terminoActivo = ref(props.q);

// Filtro por categoría (chips) y orden de productos.
const filtroCat = ref('');
const orden = ref('');

const categoriasVisibles = computed(() => {
    let lista = categorias.value;
    if (filtroCat.value) lista = lista.filter((c) => c.id === filtroCat.value);
    if (!orden.value) return lista;
    return lista.map((c) => ({
        ...c,
        productos: [...c.productos].sort((a, b) => {
            if (orden.value === 'precio_asc') return a.precio - b.precio;
            if (orden.value === 'precio_desc') return b.precio - a.precio;
            return a.nombre.localeCompare(b.nombre);
        }),
    }));
});

async function cargar(q = '') {
    cargando.value = true;
    try {
        const { data } = await api.get('/catalogo', { params: q ? { q } : {} });
        categorias.value = data.categorias;
        terminoActivo.value = data.q;
    } finally {
        cargando.value = false;
    }
}

function incrementar(p) {
    const actual = cantidadDe(p.id);
    if (actual === 0) agregar(p, 1);
    else cambiarCantidad(p.id, actual + 1);
}
function decrementar(p) {
    const actual = cantidadDe(p.id);
    if (actual <= 1) quitar(p.id);
    else cambiarCantidad(p.id, actual - 1);
}

function precio(n) {
    return `Bs ${Number(n).toFixed(2)}`;
}

onMounted(() => cargar(props.q));
</script>

<template>
    <Head title="Menú" />
    <AppLayout titulo="Nuestro menú">
        <div class="fila-entre">
            <p v-if="terminoActivo" class="text-suave fila" style="gap:.4rem;">
                <Search :size="16" /> Resultados para: <strong>{{ terminoActivo }}</strong>
            </p>
            <span v-else></span>
            <Link href="/carrito" class="btn btn--secundario fila" style="gap:.5rem; position:relative;">
                <ShoppingCart :size="18" /> Ver carrito
                <span v-if="cantidadTotal" class="contador-badge">{{ cantidadTotal }}</span>
            </Link>
        </div>

        <!-- Chips de categoría + orden -->
        <div v-if="!cargando && categorias.length" class="filtros mt-2">
            <div class="chips" role="group" aria-label="Filtrar por categoría">
                <button class="chip" :class="{ 'chip--activo': !filtroCat }" type="button" @click="filtroCat = ''">Todas</button>
                <button v-for="c in categorias" :key="c.id" class="chip" :class="{ 'chip--activo': filtroCat === c.id }"
                        type="button" @click="filtroCat = filtroCat === c.id ? '' : c.id">
                    {{ c.nombre }}
                </button>
            </div>
            <select v-model="orden" class="select select--orden" aria-label="Ordenar productos">
                <option value="">Orden sugerido</option>
                <option value="precio_asc">Precio: menor a mayor</option>
                <option value="precio_desc">Precio: mayor a menor</option>
                <option value="nombre">Nombre (A–Z)</option>
            </select>
        </div>

        <!-- Skeletons mientras carga -->
        <div v-if="cargando" class="grid-cards mt-4" aria-hidden="true">
            <div v-for="n in 6" :key="n" class="card esqueleto">
                <div class="esqueleto__img"></div>
                <div class="esqueleto__linea" style="width:60%;"></div>
                <div class="esqueleto__linea" style="width:85%;"></div>
                <div class="esqueleto__linea" style="width:40%;"></div>
            </div>
        </div>

        <template v-else>
            <p v-if="!categorias.length" class="card text-suave mt-2">
                No se encontraron productos.
            </p>

            <section v-for="cat in categoriasVisibles" :key="cat.id" class="mt-4">
                <h2>{{ cat.nombre }}</h2>
                <p v-if="cat.descripcion" class="text-suave">{{ cat.descripcion }}</p>

                <div class="grid-cards mt-2">
                    <article v-for="p in cat.productos" :key="p.id" class="card producto">
                        <div class="producto__img">
                            <img v-if="p.imagen_url" :src="p.imagen_url" :alt="p.nombre" />
                            <Coffee v-else :size="40" :stroke-width="1.5" />
                        </div>
                        <h3>{{ p.nombre }}</h3>
                        <p class="text-suave producto__desc">{{ p.descripcion }}</p>

                        <div class="fila-entre mt-1">
                            <strong>{{ precio(p.precio) }}</strong>

                            <!-- Sin agregar: botón -->
                            <button v-if="cantidadDe(p.id) === 0" class="btn btn--agregar fila" style="gap:.4rem;"
                                    type="button" @click="incrementar(p)">
                                <Plus :size="16" /> Agregar
                            </button>

                            <!-- Con cantidad: stepper -->
                            <div v-else class="stepper">
                                <button class="stepper__btn" type="button" :aria-label="cantidadDe(p.id) === 1 ? 'Quitar' : 'Restar'"
                                        @click="decrementar(p)">
                                    <Trash2 v-if="cantidadDe(p.id) === 1" :size="16" />
                                    <Minus v-else :size="16" />
                                </button>
                                <span class="stepper__num" aria-live="polite">{{ cantidadDe(p.id) }}</span>
                                <button class="stepper__btn" type="button" aria-label="Sumar" @click="incrementar(p)">
                                    <Plus :size="16" />
                                </button>
                            </div>
                        </div>
                    </article>
                </div>
            </section>
        </template>
    </AppLayout>
</template>

<style scoped>
/* Filtros: chips + orden */
.filtros { display: flex; gap: .75rem; align-items: center; flex-wrap: wrap; justify-content: space-between; }
.chips { display: flex; gap: .5rem; flex-wrap: wrap; }
.chip {
    padding: .4rem .9rem; border-radius: 999px; cursor: pointer;
    border: 1px solid var(--color-borde); background: var(--color-superficie);
    color: var(--color-texto); font-weight: 600; font-size: .88rem;
    transition: background var(--transicion), border-color var(--transicion);
}
.chip:hover { border-color: var(--color-primario); }
.chip--activo { background: var(--color-primario); border-color: var(--color-primario); color: var(--color-primario-texto, #fff); }
.select--orden { width: auto; }

/* Skeletons de carga */
.esqueleto__img, .esqueleto__linea {
    background: linear-gradient(90deg, var(--color-superficie-alt) 25%, var(--color-borde) 50%, var(--color-superficie-alt) 75%);
    background-size: 200% 100%;
    animation: brillo 1.2s infinite linear;
    border-radius: var(--radio-sm);
}
.esqueleto__img { height: 120px; margin-bottom: .75rem; }
.esqueleto__linea { height: .85rem; margin-top: .55rem; }
@keyframes brillo { from { background-position: 200% 0; } to { background-position: -200% 0; } }
@media (prefers-reduced-motion: reduce) { .esqueleto__img, .esqueleto__linea { animation: none; } }

.producto { display: flex; flex-direction: column; }
.producto__img {
    height: 120px; display: flex; align-items: center; justify-content: center;
    color: var(--color-texto-suave);
    background: var(--color-superficie-alt); border-radius: var(--radio-sm);
    margin-bottom: .75rem; overflow: hidden;
}
.producto__img img { width: 100%; height: 100%; object-fit: cover; }
.producto__desc { flex: 1; font-size: .9rem; }

.btn--agregar { padding: .45rem .85rem; font-size: .9rem; }

/* Stepper de cantidad */
.stepper {
    display: inline-flex; align-items: center; gap: .25rem;
    background: var(--color-superficie-alt);
    border: 1px solid var(--color-borde);
    border-radius: 999px; padding: .2rem;
}
.stepper__btn {
    display: inline-flex; align-items: center; justify-content: center;
    width: 30px; height: 30px; border: none; border-radius: 50%;
    background: var(--color-primario); color: var(--color-primario-texto);
    cursor: pointer; transition: transform var(--transicion), background var(--transicion);
}
.stepper__btn:hover { background: var(--color-primario-hover); }
.stepper__btn:active { transform: scale(.92); }
.stepper__num { min-width: 1.6rem; text-align: center; font-weight: 700; font-variant-numeric: tabular-nums; }

/* Badge contador en el botón del carrito */
.contador-badge {
    position: absolute; top: -8px; right: -8px;
    min-width: 20px; height: 20px; padding: 0 5px;
    display: inline-flex; align-items: center; justify-content: center;
    background: var(--color-acento); color: #ffffff;
    border-radius: 999px; font-size: .72rem; font-weight: 800;
}
</style>
