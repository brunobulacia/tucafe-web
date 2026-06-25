<script setup>
import { ref, onMounted } from 'vue';
import { router, usePage, Link } from '@inertiajs/vue3';
import {
    Coffee, Search, ShoppingCart, LogOut, UserCircle,
    Type, Contrast, Eye, SunMoon,
} from 'lucide-vue-next';
import { useTema } from '@/composables/useTema';
import { useAuth } from '@/composables/useAuth';
import { useCarrito } from '@/composables/useCarrito';
import api from '@/composables/useApi';
import ToastHost from '@/Components/ToastHost.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

defineProps({
    titulo: { type: String, default: '' },
});

const page = usePage();
const { tema, fuente, contraste, aumentarFuente, reducirFuente, alternarContraste } = useTema();
const { estado, autenticado, iniciar, logout } = useAuth();
const { cantidadTotal } = useCarrito();

const busqueda = ref('');
function buscar() {
    const q = busqueda.value.trim();
    if (!q) return;
    router.get('/catalogo', { q }, { preserveState: false });
}

async function cerrarSesion() {
    await logout();
    router.visit('/');
}

// Contador de visitas (requisito web 7): registra esta página y muestra el total.
const visitas = ref(null);

onMounted(async () => {
    await iniciar();

    const pagina = (page.component || 'app').toLowerCase();
    try {
        const { data } = await api.post(`/visitas/${pagina}`);
        visitas.value = data.contador;
    } catch {
        /* el contador es no crítico */
    }
});
</script>

<template>
    <div class="layout">
        <a href="#contenido" class="sr-only">Saltar al contenido</a>

        <ToastHost />
        <ConfirmDialog />

        <header class="cabecera">
            <div class="contenedor cabecera__inner">
                <Link href="/" class="marca">
                    <span class="marca__icono" aria-hidden="true"><Coffee :size="26" :stroke-width="2" /></span>
                    <span class="marca__texto">Tu Café <small>Cotoca</small></span>
                </Link>

                <form class="buscador" role="search" @submit.prevent="buscar">
                    <label for="buscar" class="sr-only">Buscar en el menú</label>
                    <input
                        id="buscar"
                        v-model="busqueda"
                        class="input"
                        type="search"
                        placeholder="Buscar productos o categorías…"
                    />
                    <button class="btn fila" style="gap:.4rem;" type="submit" aria-label="Buscar">
                        <Search :size="18" /> <span class="solo-ancho">Buscar</span>
                    </button>
                </form>

                <nav class="nav" aria-label="Principal">
                    <Link href="/catalogo" class="nav__link">Menú</Link>

                    <Link href="/carrito" class="nav__carrito" aria-label="Ver carrito">
                        <ShoppingCart :size="20" />
                        <span v-if="cantidadTotal" class="contador-badge">{{ cantidadTotal }}</span>
                    </Link>

                    <template v-if="autenticado">
                        <Link href="/home" class="nav__link fila" style="gap:.35rem;">
                            <UserCircle :size="18" /> {{ estado.usuario.nombre }}
                        </Link>
                        <button type="button" class="btn btn--secundario fila" style="gap:.4rem;" @click="cerrarSesion">
                            <LogOut :size="16" /> Salir
                        </button>
                    </template>
                    <template v-else>
                        <Link href="/login" class="nav__link">Ingresar</Link>
                        <Link href="/registro" class="btn btn--secundario">Crear cuenta</Link>
                    </template>
                </nav>
            </div>

            <!-- Barra de tema + accesibilidad -->
            <div class="barra-accesibilidad">
                <div class="contenedor fila" style="justify-content: flex-end; flex-wrap: wrap;">
                    <label class="ctrl">
                        <SunMoon :size="16" aria-hidden="true" />
                        <span class="sr-only">Tema</span>
                        <select v-model="tema" class="select select--mini" aria-label="Seleccionar tema">
                            <option value="auto">Día/Noche (auto)</option>
                            <option value="dia">Día</option>
                            <option value="noche">Noche</option>
                            <option value="ninos">Niños</option>
                            <option value="jovenes">Jóvenes/Adultos</option>
                        </select>
                    </label>

                    <div class="ctrl" role="group" aria-label="Tamaño de letra">
                        <Type :size="16" aria-hidden="true" />
                        <button class="btn btn--mini" type="button" @click="reducirFuente" aria-label="Reducir letra">A−</button>
                        <span class="ctrl__valor">{{ fuente.toUpperCase() }}</span>
                        <button class="btn btn--mini" type="button" @click="aumentarFuente" aria-label="Aumentar letra">A+</button>
                    </div>

                    <button
                        class="btn btn--mini fila"
                        style="gap:.35rem;"
                        type="button"
                        :aria-pressed="contraste === 'alto'"
                        @click="alternarContraste"
                    >
                        <Contrast :size="16" /> {{ contraste === 'alto' ? 'Contraste alto' : 'Contraste' }}
                    </button>
                </div>
            </div>
        </header>

        <main id="contenido" class="contenido">
            <div class="contenedor">
                <h1 v-if="titulo" class="titulo-pagina">{{ titulo }}</h1>
                <slot />
            </div>
        </main>

        <footer class="pie">
            <div class="contenedor fila-entre">
                <span>© {{ new Date().getFullYear() }} Tu Café - Cotoca. Familia Vaca Sánchez.</span>
                <span class="text-suave fila" style="gap:.4rem;" aria-live="polite">
                    <Eye :size="16" /> Visitas a esta página:
                    <strong>{{ visitas !== null ? visitas : '—' }}</strong>
                </span>
            </div>
        </footer>
    </div>
</template>

<style scoped>
.layout { display: flex; flex-direction: column; min-height: 100vh; }

.cabecera {
    background: var(--color-superficie);
    border-bottom: 1px solid var(--color-borde);
    position: sticky; top: 0; z-index: 20;
}
.cabecera__inner {
    display: flex; align-items: center; gap: 1.25rem;
    padding-top: .75rem; padding-bottom: .75rem; flex-wrap: wrap;
}
.marca { display: flex; align-items: center; gap: .5rem; font-weight: 800; font-size: 1.2rem; color: var(--color-texto); }
.marca:hover { text-decoration: none; }
.marca__icono { display: inline-flex; color: var(--color-primario); }
.marca__texto small { display: block; font-size: .65rem; letter-spacing: .15em; color: var(--color-texto-suave); text-transform: uppercase; }

.buscador { display: flex; gap: .5rem; flex: 1 1 280px; max-width: 460px; }

.nav { display: flex; align-items: center; gap: 1rem; }
.nav__link { font-weight: 600; color: var(--color-texto); display: inline-flex; align-items: center; }

.nav__carrito {
    position: relative; display: inline-flex; align-items: center; justify-content: center;
    width: 40px; height: 40px; border-radius: 50%; color: var(--color-texto);
    transition: background var(--transicion);
}
.nav__carrito:hover { background: var(--color-superficie-alt); text-decoration: none; }
.contador-badge {
    position: absolute; top: -2px; right: -2px;
    min-width: 18px; height: 18px; padding: 0 4px;
    display: inline-flex; align-items: center; justify-content: center;
    background: var(--color-acento); color: #ffffff;
    border-radius: 999px; font-size: .68rem; font-weight: 800; line-height: 1;
    box-shadow: 0 0 0 2px var(--color-superficie);
}

.barra-accesibilidad {
    background: var(--color-superficie-alt);
    border-top: 1px solid var(--color-borde);
    padding: .35rem 0;
    font-size: .85rem;
}
.ctrl { display: inline-flex; align-items: center; gap: .4rem; }
.ctrl__valor { min-width: 2ch; text-align: center; font-weight: 700; }
.select--mini { width: auto; padding: .25rem .5rem; }
.btn--mini { padding: .25rem .55rem; font-size: .8rem; }

.contenido { flex: 1 1 auto; padding: 2rem 0; }
.titulo-pagina { margin-bottom: 1.25rem; }

.pie {
    background: var(--color-superficie);
    border-top: 1px solid var(--color-borde);
    padding: 1.25rem 0;
    color: var(--color-texto-suave);
    font-size: .9rem;
}
</style>
