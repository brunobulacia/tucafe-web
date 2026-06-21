<script setup>
import { onMounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { Coffee, UtensilsCrossed, Bike, CreditCard } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useAuth } from '@/composables/useAuth';

const { autenticado, iniciar } = useAuth();
onMounted(() => iniciar());
</script>

<template>
    <Head title="Inicio" />
    <AppLayout>
        <section class="hero card">
            <div class="hero__texto">
                <span class="badge">Cotoca · frente a la Plaza Principal</span>
                <h1>Tu Café, como en casa</h1>
                <p class="text-suave">
                    Cafetería y repostería tradicional de la familia Vaca Sánchez.
                    Pedí en el local o a domicilio, seguí tu pedido y pagá en línea.
                </p>
                <div class="fila mt-2">
                    <Link href="/catalogo" class="btn">Ver el menú</Link>
                    <Link v-if="autenticado" href="/home" class="btn btn--secundario">Mi cuenta</Link>
                    <Link v-else href="/registro" class="btn btn--secundario">Crear cuenta</Link>
                </div>
            </div>
            <div class="hero__arte" aria-hidden="true">
                <Coffee :size="96" :stroke-width="1.25" />
            </div>
        </section>

        <section class="grid-cards mt-4">
            <article class="card">
                <h3 class="fila" style="gap:.5rem;"><UtensilsCrossed :size="22" /> Pedí en el local</h3>
                <p class="text-suave">Elegí tu mesa y armá tu pedido; la cocina lo prepara al instante.</p>
            </article>
            <article class="card">
                <h3 class="fila" style="gap:.5rem;"><Bike :size="22" /> Delivery propio</h3>
                <p class="text-suave">Lo llevamos a tu puerta. Seguí al repartidor en tiempo real.</p>
            </article>
            <article class="card">
                <h3 class="fila" style="gap:.5rem;"><CreditCard :size="22" /> Pago en línea</h3>
                <p class="text-suave">QR de PagoFácil, pago único o en cuotas, de forma segura.</p>
            </article>
        </section>
    </AppLayout>
</template>

<style scoped>
.hero {
    display: grid; grid-template-columns: 1.4fr 1fr; gap: 1.5rem; align-items: center;
    background: linear-gradient(135deg, var(--color-superficie), var(--color-superficie-alt));
}
.hero h1 { font-size: clamp(1.8rem, 4vw, 2.8rem); margin-top: .5rem; }
.hero__arte { display: flex; justify-content: center; color: var(--color-primario); }
.hero h3 :deep(svg) { color: var(--color-primario); }
@media (max-width: 720px) {
    .hero { grid-template-columns: 1fr; }
}
</style>
