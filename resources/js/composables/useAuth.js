import { reactive, computed } from 'vue';
import api, { setToken, getToken } from '@/composables/useApi';

/*
 * Estado de autenticación del cliente (JWT en localStorage).
 * El backend es stateless; este store mantiene el usuario y su matriz
 * de permisos para condicionar la UI (menú dinámico, botones, etc.).
 */

const estado = reactive({
    usuario: null,
    permisos: {},
    cargando: false,
    iniciado: false,
});

function aplicarSesion({ usuario, permisos }) {
    estado.usuario = usuario ?? null;
    estado.permisos = permisos ?? {};
}

function limpiar() {
    setToken(null);
    estado.usuario = null;
    estado.permisos = {};
}

export function useAuth() {
    return {
        estado,
        autenticado: computed(() => !!estado.usuario),
        rolId: computed(() => estado.usuario?.rol_id ?? null),

        /** Recupera la sesión si hay token guardado (al cargar la app). */
        async iniciar() {
            if (estado.iniciado) return;
            estado.iniciado = true;
            if (!getToken()) return;
            try {
                const { data } = await api.get('/auth/me');
                aplicarSesion(data);
            } catch {
                limpiar();
            }
        },

        async login(correo, password) {
            estado.cargando = true;
            try {
                const { data } = await api.post('/auth/login', { correo, password });
                setToken(data.access_token);
                aplicarSesion(data);
                return data.usuario;
            } finally {
                estado.cargando = false;
            }
        },

        async registrar(payload) {
            estado.cargando = true;
            try {
                const { data } = await api.post('/auth/register', payload);
                setToken(data.access_token);
                aplicarSesion(data);
                return data.usuario;
            } finally {
                estado.cargando = false;
            }
        },

        async logout() {
            try { await api.post('/auth/logout'); } catch { /* ignora */ }
            limpiar();
        },

        /** ¿La sesión actual puede ejecutar la acción sobre el recurso? */
        puede(recurso, accion = 'ver') {
            return !!estado.permisos?.[recurso]?.[accion];
        },
    };
}
