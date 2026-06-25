<script setup>
import { CheckCircle2, XCircle, Info, X } from 'lucide-vue-next';
import { useToast } from '@/composables/useUI';

const { toasts, cerrarToast } = useToast();

const iconos = { exito: CheckCircle2, error: XCircle, info: Info };
</script>

<template>
    <div class="toast-host" aria-live="polite" aria-atomic="true">
        <TransitionGroup name="toast">
            <div v-for="t in toasts" :key="t.id" class="toast" :class="`toast--${t.tipo}`" role="status">
                <component :is="iconos[t.tipo]" :size="20" class="toast__icono" />
                <span class="toast__msg">{{ t.mensaje }}</span>
                <button class="toast__cerrar" aria-label="Cerrar" @click="cerrarToast(t.id)">
                    <X :size="16" />
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>

<style scoped>
.toast-host {
    position: fixed; top: 1rem; right: 1rem; z-index: 100;
    display: flex; flex-direction: column; gap: .6rem; max-width: 360px;
}
.toast {
    display: flex; align-items: center; gap: .6rem;
    padding: .75rem .9rem; border-radius: var(--radio-sm);
    background: var(--color-superficie); color: var(--color-texto);
    border: 1px solid var(--color-borde); box-shadow: var(--sombra-fuerte);
    border-left-width: 5px;
}
.toast--exito { border-left-color: var(--color-exito); }
.toast--error { border-left-color: var(--color-error); }
.toast--info  { border-left-color: var(--color-info); }
.toast--exito .toast__icono { color: var(--color-exito); }
.toast--error .toast__icono { color: var(--color-error); }
.toast--info  .toast__icono { color: var(--color-info); }
.toast__msg { flex: 1; font-size: .92rem; }
.toast__cerrar {
    border: none; background: transparent; color: var(--color-texto-suave);
    cursor: pointer; display: inline-flex; padding: 2px; border-radius: 4px;
}
.toast__cerrar:hover { background: var(--color-superficie-alt); }

.toast-enter-active, .toast-leave-active { transition: all .25s ease; }
.toast-enter-from { opacity: 0; transform: translateX(20px); }
.toast-leave-to { opacity: 0; transform: translateX(20px); }
</style>
