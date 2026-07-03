import { reactive, computed } from 'vue';
import api, { setToken, getToken } from '@/composables/useApi';

/*
 * Estado de autenticación del cliente (JWT en localStorage).
 * El backend es stateless; este store mantiene el usuario y su matriz
 * de permisos para condicionar la UI (menú dinámico, botones, etc.).
 *
 * La sesión se persiste y se rehidrata de forma SÍNCRONA al cargar la app,
 * para que el header refleje al instante si hay sesión (sin parpadeo ni
 * mostrar "Ingresar/Crear cuenta" estando logueado). Luego se revalida
 * contra /auth/me en segundo plano.
 */

const SESION_KEY = 'tc_sesion';

function leerSesion() {
    try {
        return JSON.parse(localStorage.getItem(SESION_KEY)) || { usuario: null, permisos: {} };
    } catch {
        return { usuario: null, permisos: {} };
    }
}

const inicial = getToken() ? leerSesion() : { usuario: null, permisos: {} };

const estado = reactive({
    usuario: inicial.usuario,
    permisos: inicial.permisos,
    cargando: false,
    iniciado: false,
});

function aplicarSesion({ usuario, permisos }) {
    estado.usuario = usuario ?? null;
    estado.permisos = permisos ?? {};
    localStorage.setItem(SESION_KEY, JSON.stringify({
        usuario: estado.usuario,
        permisos: estado.permisos,
    }));
}

function limpiar() {
    setToken(null);
    estado.usuario = null;
    estado.permisos = {};
    localStorage.removeItem(SESION_KEY);
}

export function useAuth() {
    return {
        estado,
        autenticado: computed(() => !!estado.usuario),
        rolId: computed(() => estado.usuario?.rol_id ?? null),

        /** Revalida la sesión contra el backend si hay token guardado. */
        async iniciar() {
            if (estado.iniciado) return;
            estado.iniciado = true;
            if (!getToken()) {
                limpiar();
                return;
            }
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

        /** Refresca los datos del usuario en memoria y localStorage (tras editar el perfil). */
        actualizarUsuario(usuario) {
            aplicarSesion({ usuario, permisos: estado.permisos });
        },

        /** ¿La sesión actual puede ejecutar la acción sobre el recurso? */
        puede(recurso, accion = 'ver') {
            return !!estado.permisos?.[recurso]?.[accion];
        },
    };
}
