<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useAuth } from '@/composables/useAuth';

const { registrar, estado } = useAuth();

const form = ref({
    nombre: '', apellido: '', ci: '', telefono: '',
    correo: '', password: '', password_confirmation: '',
});
const errores = ref({});
const errorGeneral = ref('');

async function enviar() {
    errores.value = {};
    errorGeneral.value = '';
    try {
        await registrar(form.value);
        router.visit('/home');
    } catch (e) {
        if (e.response?.status === 422) {
            errores.value = e.response.data.errors || {};
        } else {
            errorGeneral.value = e.response?.data?.message || 'No se pudo crear la cuenta.';
        }
    }
}
</script>

<template>
    <Head title="Crear cuenta" />
    <AppLayout titulo="Crear cuenta">
        <form class="card" style="max-width: 520px; margin: 0 auto;" @submit.prevent="enviar">
            <p v-if="errorGeneral" class="alerta alerta--error" role="alert">{{ errorGeneral }}</p>

            <div class="fila" style="gap: 1rem; align-items: flex-start;">
                <div class="campo" style="flex:1;">
                    <label class="label" for="nombre">Nombre</label>
                    <input id="nombre" v-model="form.nombre" class="input" required />
                    <p v-if="errores.nombre" class="error-text">{{ errores.nombre[0] }}</p>
                </div>
                <div class="campo" style="flex:1;">
                    <label class="label" for="apellido">Apellido</label>
                    <input id="apellido" v-model="form.apellido" class="input" required />
                    <p v-if="errores.apellido" class="error-text">{{ errores.apellido[0] }}</p>
                </div>
            </div>

            <div class="fila" style="gap: 1rem; align-items: flex-start;">
                <div class="campo" style="flex:1;">
                    <label class="label" for="ci">CI</label>
                    <input id="ci" v-model="form.ci" class="input" required />
                    <p v-if="errores.ci" class="error-text">{{ errores.ci[0] }}</p>
                </div>
                <div class="campo" style="flex:1;">
                    <label class="label" for="telefono">Teléfono</label>
                    <input id="telefono" v-model="form.telefono" class="input" />
                    <p v-if="errores.telefono" class="error-text">{{ errores.telefono[0] }}</p>
                </div>
            </div>

            <div class="campo">
                <label class="label" for="correo">Correo</label>
                <input id="correo" v-model="form.correo" class="input" type="email" required />
                <p v-if="errores.correo" class="error-text">{{ errores.correo[0] }}</p>
            </div>

            <div class="fila" style="gap: 1rem; align-items: flex-start;">
                <div class="campo" style="flex:1;">
                    <label class="label" for="password">Contraseña</label>
                    <input id="password" v-model="form.password" class="input" type="password" required />
                    <p v-if="errores.password" class="error-text">{{ errores.password[0] }}</p>
                </div>
                <div class="campo" style="flex:1;">
                    <label class="label" for="password2">Repetir contraseña</label>
                    <input id="password2" v-model="form.password_confirmation" class="input" type="password" required />
                </div>
            </div>

            <button class="btn btn--bloque" type="submit" :disabled="estado.cargando">
                {{ estado.cargando ? 'Creando…' : 'Crear cuenta' }}
            </button>

            <p class="text-center text-suave mt-2">
                ¿Ya tenés cuenta? <a href="/login">Ingresá</a>
            </p>
        </form>
    </AppLayout>
</template>
