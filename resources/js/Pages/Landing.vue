<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
</script>

<template>
    <Head title="Inicio" />
    <AppLayout>
        <section class="hero card">
            <div class="hero__texto">
                <span class="badge">Cotoca · frente a la Plaza Principal</span>
                <h1>Tu Café, como en casa ☕</h1>
                <p class="text-suave">
                    Cafetería y repostería tradicional de la familia Vaca Sánchez.
                    Pedí en el local o a domicilio, seguí tu pedido y pagá en línea.
                </p>
                <div class="fila mt-2">
                    <Link href="/catalogo" class="btn">Ver el menú</Link>
                    <Link href="/registro" class="btn btn--secundario">Crear cuenta</Link>
                </div>
            </div>
            <div class="hero__arte" aria-hidden="true">🥐☕🍰</div>
        </section>

        <section class="grid-cards mt-4">
            <article class="card">
                <h3>🍽️ Pedí en el local</h3>
                <p class="text-suave">Elegí tu mesa y armá tu pedido; la cocina lo prepara al instante.</p>
            </article>
            <article class="card">
                <h3>🛵 Delivery propio</h3>
                <p class="text-suave">Lo llevamos a tu puerta. Seguí al repartidor en tiempo real.</p>
            </article>
            <article class="card">
                <h3>💳 Pago en línea</h3>
                <p class="text-suave">QR de PagoFácil, pago único o en cuotas. Sin guardar tu tarjeta.</p>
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
.hero__arte { font-size: clamp(3rem, 10vw, 6rem); text-align: center; }
@media (max-width: 720px) {
    .hero { grid-template-columns: 1fr; }
}
</style>
