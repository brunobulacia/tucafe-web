<script setup>
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

defineProps({
    pagina: { type: Number, default: 1 },
    paginas: { type: Number, default: 1 },
    total: { type: Number, default: 0 },
});
defineEmits(['cambiar']);
</script>

<template>
    <nav v-if="paginas > 1" class="paginador" aria-label="Paginación">
        <button class="btn btn--secundario btn--pag fila" :disabled="pagina <= 1" @click="$emit('cambiar', pagina - 1)">
            <ChevronLeft :size="15" /> Anterior
        </button>
        <span class="text-suave">Página {{ pagina }} de {{ paginas }} · {{ total }} registros</span>
        <button class="btn btn--secundario btn--pag fila" :disabled="pagina >= paginas" @click="$emit('cambiar', pagina + 1)">
            Siguiente <ChevronRight :size="15" />
        </button>
    </nav>
</template>

<style scoped>
.paginador {
    display: flex; align-items: center; justify-content: center; gap: 1rem;
    margin-top: 1rem; font-size: .9rem; flex-wrap: wrap;
}
.btn--pag { gap: .3rem; padding: .35rem .7rem; font-size: .85rem; }
</style>
