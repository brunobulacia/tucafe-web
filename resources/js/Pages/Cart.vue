<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { Trash2, ArrowRight } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useCarrito } from '@/composables/useCarrito';

const { items, subtotal, cambiarCantidad, quitar, vaciar } = useCarrito();

function precio(n) { return `Bs ${Number(n).toFixed(2)}`; }
</script>

<template>
    <Head title="Carrito" />
    <AppLayout titulo="Tu carrito">
        <div v-if="!items.length" class="card text-suave">
            Tu carrito está vacío. <Link href="/catalogo">Ver el menú</Link>.
        </div>

        <div v-else class="pila">
            <div class="card" style="overflow-x:auto;">
                <table class="tabla">
                    <thead><tr><th>Producto</th><th>Precio</th><th>Cantidad</th><th>Subtotal</th><th></th></tr></thead>
                    <tbody>
                        <tr v-for="i in items" :key="i.producto_id">
                            <td>
                                {{ i.nombre }}
                                <input v-model="i.observacion" class="input" placeholder="Observación (ej. sin azúcar)" style="margin-top:.35rem; font-size:.85rem;" />
                            </td>
                            <td>{{ precio(i.precio) }}</td>
                            <td>
                                <input class="input" type="number" min="1" :value="i.cantidad" style="width:80px;"
                                       @input="cambiarCantidad(i.producto_id, parseInt($event.target.value) || 1)" />
                            </td>
                            <td>{{ precio(i.precio * i.cantidad) }}</td>
                            <td><button class="btn btn--mini btn--secundario" :aria-label="`Quitar ${i.nombre}`" @click="quitar(i.producto_id)"><Trash2 :size="16" /></button></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="fila-entre">
                <button class="btn btn--secundario" @click="vaciar">Vaciar carrito</button>
                <div class="fila" style="gap:1.5rem;">
                    <strong style="font-size:1.2rem;">Subtotal: {{ precio(subtotal) }}</strong>
                    <button class="btn fila" style="gap:.4rem;" @click="router.visit('/checkout')">
                        Continuar al pago <ArrowRight :size="18" />
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.btn--mini { padding: .3rem .6rem; font-size: .85rem; }
</style>
