<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useAuth } from '@/composables/useAuth';

const { login, estado } = useAuth();

const form = ref({ correo: '', password: '' });
const error = ref('');

async function enviar() {
    error.value = '';
    try {
        await login(form.value.correo, form.value.password);
        router.visit('/home');
    } catch (e) {
        error.value = e.response?.data?.message || 'No se pudo iniciar sesión.';
    }
}
</script>

<template>
    <Head title="Ingresar" />
    <AppLayout titulo="Ingresar">
        <form class="card" style="max-width: 420px; margin: 0 auto;" @submit.prevent="enviar">
            <p v-if="error" class="alerta alerta--error" role="alert">{{ error }}</p>

            <div class="campo">
                <label class="label" for="correo">Correo</label>
                <input id="correo" v-model="form.correo" class="input" type="email" required autocomplete="email" />
            </div>

            <div class="campo">
                <label class="label" for="password">Contraseña</label>
                <input id="password" v-model="form.password" class="input" type="password" required autocomplete="current-password" />
            </div>

            <button class="btn btn--bloque" type="submit" :disabled="estado.cargando">
                {{ estado.cargando ? 'Ingresando…' : 'Ingresar' }}
            </button>

            <p class="text-center text-suave mt-2">
                ¿No tenés cuenta? <a href="/registro">Registrate</a>
            </p>
        </form>
    </AppLayout>
</template>
