import { reactive } from 'vue';

/*
 * UI transversal sin window.alert/confirm:
 *  - useToast(): notificaciones temporales (éxito/error/info).
 *  - useConfirm(): diálogo de confirmación que devuelve una Promise<boolean>.
 *
 * El estado es a nivel de módulo (singleton). Los componentes host
 * (ToastHost.vue, ConfirmDialog.vue) se montan una vez en el AppLayout.
 */

/* ----------------------------- Toasts ----------------------------- */
const toasts = reactive([]);
let seq = 0;

function lanzar(tipo, mensaje, ms = 3800) {
    const id = ++seq;
    toasts.push({ id, tipo, mensaje });
    setTimeout(() => cerrarToast(id), ms);
    return id;
}

function cerrarToast(id) {
    const i = toasts.findIndex((t) => t.id === id);
    if (i !== -1) toasts.splice(i, 1);
}

export function useToast() {
    return {
        toasts,
        cerrarToast,
        exito: (m) => lanzar('exito', m),
        error: (m) => lanzar('error', m),
        info: (m) => lanzar('info', m),
    };
}

/* --------------------------- Confirmación --------------------------- */
const confirmState = reactive({
    abierto: false,
    titulo: '',
    mensaje: '',
    confirmarTexto: 'Confirmar',
    cancelarTexto: 'Cancelar',
    peligro: false,
    _resolve: null,
});

export function useConfirm() {
    /** Abre el diálogo y resuelve true/false según la elección del usuario. */
    function confirmar(opciones = {}) {
        Object.assign(confirmState, {
            abierto: true,
            titulo: opciones.titulo ?? '¿Confirmar acción?',
            mensaje: opciones.mensaje ?? '',
            confirmarTexto: opciones.confirmarTexto ?? 'Confirmar',
            cancelarTexto: opciones.cancelarTexto ?? 'Cancelar',
            peligro: opciones.peligro ?? false,
        });
        return new Promise((resolve) => {
            confirmState._resolve = resolve;
        });
    }

    function responder(valor) {
        confirmState.abierto = false;
        const r = confirmState._resolve;
        confirmState._resolve = null;
        if (r) r(valor);
    }

    return { confirmState, confirmar, responder };
}
