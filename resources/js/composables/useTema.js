import { ref, watch } from 'vue';

/*
 * Gestión de tema y accesibilidad (requisito web 5).
 * Persiste en localStorage y aplica atributos data-* en <html>.
 *
 *   tema:      'auto' | 'dia' | 'noche' | 'ninos' | 'jovenes'
 *   fuente:    'sm' | 'md' | 'lg' | 'xl'
 *   contraste: 'normal' | 'alto'
 *
 * 'auto' resuelve Día/Noche según la hora del cliente (06:00–18:59 = día).
 */

const TEMAS = ['auto', 'dia', 'noche', 'ninos', 'jovenes'];

const tema = ref(localStorage.getItem('tc_tema') || 'auto');
const fuente = ref(localStorage.getItem('tc_fuente') || 'md');
const contraste = ref(localStorage.getItem('tc_contraste') || 'normal');

function resolverTema(valor) {
    if (valor !== 'auto') return valor;
    const hora = new Date().getHours();
    return hora >= 6 && hora < 19 ? 'dia' : 'noche';
}

function aplicar() {
    const html = document.documentElement;
    html.setAttribute('data-tema', resolverTema(tema.value));
    html.setAttribute('data-fuente', fuente.value);
    html.setAttribute('data-contraste', contraste.value === 'alto' ? 'alto' : 'normal');
}

watch([tema, fuente, contraste], () => {
    localStorage.setItem('tc_tema', tema.value);
    localStorage.setItem('tc_fuente', fuente.value);
    localStorage.setItem('tc_contraste', contraste.value);
    aplicar();
}, { immediate: true });

// Reevaluar modo automático cada 10 min por si cambia la franja horaria.
if (typeof window !== 'undefined') {
    setInterval(() => { if (tema.value === 'auto') aplicar(); }, 600000);
}

export function useTema() {
    return {
        tema,
        fuente,
        contraste,
        temasDisponibles: TEMAS,
        aumentarFuente() {
            const orden = ['sm', 'md', 'lg', 'xl'];
            const i = orden.indexOf(fuente.value);
            if (i < orden.length - 1) fuente.value = orden[i + 1];
        },
        reducirFuente() {
            const orden = ['sm', 'md', 'lg', 'xl'];
            const i = orden.indexOf(fuente.value);
            if (i > 0) fuente.value = orden[i - 1];
        },
        alternarContraste() {
            contraste.value = contraste.value === 'alto' ? 'normal' : 'alto';
        },
    };
}
