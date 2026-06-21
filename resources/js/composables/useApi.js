import axios from 'axios';

/*
 * Cliente HTTP para la API REST de Laravel.
 * Inyecta el token JWT (guardado en localStorage tras el login) en cada
 * petición y centraliza el manejo de expiración del token.
 */

const api = axios.create({
    baseURL: '/api',
    headers: { Accept: 'application/json' },
});

export const TOKEN_KEY = 'tc_token';

export function setToken(token) {
    if (token) localStorage.setItem(TOKEN_KEY, token);
    else localStorage.removeItem(TOKEN_KEY);
}

export function getToken() {
    return localStorage.getItem(TOKEN_KEY);
}

api.interceptors.request.use((config) => {
    const token = getToken();
    if (token) config.headers.Authorization = `Bearer ${token}`;
    return config;
});

api.interceptors.response.use(
    (resp) => resp,
    (error) => {
        if (error.response?.status === 401) {
            setToken(null);
        }
        return Promise.reject(error);
    },
);

export function useApi() {
    return { api, setToken, getToken };
}

export default api;
