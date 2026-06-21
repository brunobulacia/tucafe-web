<script setup>
import { ref, onMounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import api from '@/composables/useApi';
import { useCarrito } from '@/composables/useCarrito';

const props = defineProps({
    q: { type: String, default: '' },
});

const { agregar, cantidadTotal } = useCarrito();

const categorias = ref([]);
const cargando = ref(true);
const terminoActivo = ref(props.q);
const agregadoId = ref(null);

function agregarAlCarrito(p) {
    agregar(p, 1);
    agregadoId.value = p.id;
    setTimeout(() => { if (agregadoId.value === p.id) agregadoId.value = null; }, 1200);
}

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

function precio(n) {
    return `Bs ${Number(n).toFixed(2)}`;
}

onMounted(() => cargar(props.q));
</script>

<template>
    <Head title="Menú" />
    <AppLayout titulo="Nuestro menú">
        <div class="fila-entre">
            <p v-if="terminoActivo" class="text-suave mt-1">
                Resultados para: <strong>{{ terminoActivo }}</strong>
            </p>
            <span v-else></span>
            <Link href="/carrito" class="btn btn--secundario">🛒 Carrito ({{ cantidadTotal }})</Link>
        </div>

        <p v-if="cargando" class="text-suave">Cargando menú…</p>

        <template v-else>
            <p v-if="!categorias.length" class="card text-suave">
                No se encontraron productos.
            </p>

            <section v-for="cat in categorias" :key="cat.id" class="mt-4">
                <h2>{{ cat.nombre }}</h2>
                <p v-if="cat.descripcion" class="text-suave">{{ cat.descripcion }}</p>

                <div class="grid-cards mt-2">
                    <article v-for="p in cat.productos" :key="p.id" class="card producto">
                        <div class="producto__img" aria-hidden="true">
                            <img v-if="p.imagen" :src="`/images/productos/${p.imagen}`" :alt="p.nombre" />
                            <span v-else>☕</span>
                        </div>
                        <h3>{{ p.nombre }}</h3>
                        <p class="text-suave producto__desc">{{ p.descripcion }}</p>
                        <div class="fila-entre mt-1">
                            <strong>{{ precio(p.precio) }}</strong>
                            <button class="btn btn--mini" type="button" @click="agregarAlCarrito(p)">
                                {{ agregadoId === p.id ? '✓ Agregado' : 'Agregar' }}
                            </button>
                        </div>
                    </article>
                </div>
            </section>
        </template>
    </AppLayout>
</template>

<style scoped>
.producto { display: flex; flex-direction: column; }
.producto__img {
    height: 120px; display: flex; align-items: center; justify-content: center;
    font-size: 3rem; background: var(--color-superficie-alt); border-radius: var(--radio-sm);
    margin-bottom: .75rem; overflow: hidden;
}
.producto__img img { width: 100%; height: 100%; object-fit: cover; }
.producto__desc { flex: 1; font-size: .9rem; }
.btn--mini { padding: .3rem .7rem; font-size: .85rem; }
</style>
