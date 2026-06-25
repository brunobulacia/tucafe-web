<script setup>
import { AlertTriangle, HelpCircle } from 'lucide-vue-next';
import { useConfirm } from '@/composables/useUI';

const { confirmState, responder } = useConfirm();
</script>

<template>
    <Transition name="modal">
        <div v-if="confirmState.abierto" class="modal-overlay" @click.self="responder(false)">
            <div class="modal" role="dialog" aria-modal="true" :aria-label="confirmState.titulo">
                <div class="modal__icono" :class="confirmState.peligro ? 'es-peligro' : ''">
                    <AlertTriangle v-if="confirmState.peligro" :size="26" />
                    <HelpCircle v-else :size="26" />
                </div>
                <h3 class="modal__titulo">{{ confirmState.titulo }}</h3>
                <p v-if="confirmState.mensaje" class="modal__msg text-suave">{{ confirmState.mensaje }}</p>
                <div class="modal__acciones">
                    <button class="btn btn--secundario" @click="responder(false)">{{ confirmState.cancelarTexto }}</button>
                    <button class="btn" :class="confirmState.peligro ? 'btn--peligro' : ''" @click="responder(true)">
                        {{ confirmState.confirmarTexto }}
                    </button>
                </div>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
.modal-overlay {
    position: fixed; inset: 0; z-index: 120;
    background: rgba(0, 0, 0, 0.45);
    display: flex; align-items: center; justify-content: center; padding: 1rem;
}
.modal {
    background: var(--color-superficie); color: var(--color-texto);
    border: 1px solid var(--color-borde); border-radius: var(--radio);
    box-shadow: var(--sombra-fuerte); padding: 1.5rem; max-width: 400px; width: 100%;
    text-align: center;
}
.modal__icono {
    width: 54px; height: 54px; margin: 0 auto .75rem;
    display: flex; align-items: center; justify-content: center;
    border-radius: 50%; background: var(--color-superficie-alt); color: var(--color-info);
}
.modal__icono.es-peligro { background: color-mix(in srgb, var(--color-error) 14%, transparent); color: var(--color-error); }
.modal__titulo { margin: 0 0 .35rem; }
.modal__msg { margin: 0 0 1.25rem; }
.modal__acciones { display: flex; gap: .75rem; justify-content: center; }
.btn--peligro { background: var(--color-error); border-color: var(--color-error); color: #fff; }
.btn--peligro:hover { background: #a91f1f; }

.modal-enter-active, .modal-leave-active { transition: opacity .2s ease; }
.modal-enter-active .modal, .modal-leave-active .modal { transition: transform .2s ease; }
.modal-enter-from, .modal-leave-to { opacity: 0; }
.modal-enter-from .modal, .modal-leave-to .modal { transform: scale(.94); }
</style>
