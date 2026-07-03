<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { router, usePage, Link } from '@inertiajs/vue3';
import {
    Coffee, Search, ShoppingCart, LogOut, UserCircle, ChevronDown,
    Type, Contrast, Eye, SunMoon, Accessibility,
} from 'lucide-vue-next';
import { useTema } from '@/composables/useTema';
import { useAuth } from '@/composables/useAuth';
import { useCarrito } from '@/composables/useCarrito';
import api from '@/composables/useApi';
import ToastHost from '@/Components/ToastHost.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import Breadcrumbs from '@/Components/Breadcrumbs.vue';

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

// Link activo en la navegación (comparación por ruta, sin query).
const rutaActual = computed(() => (page.url || '/').split('?')[0]);
const esActiva = (href) => rutaActual.value === href;

// Desplegables del header: accesibilidad y menú de usuario.
const panelAcc = ref(false);
const accRef = ref(null);
const menuUser = ref(false);
const userRef = ref(null);
function clickFuera(e) {
    if (panelAcc.value && accRef.value && !accRef.value.contains(e.target)) panelAcc.value = false;
    if (menuUser.value && userRef.value && !userRef.value.contains(e.target)) menuUser.value = false;
}
function teclaEscape(e) {
    if (e.key === 'Escape') {
        panelAcc.value = false;
        menuUser.value = false;
    }
}

// Sombra del header al scrollear (es sticky).
const conSombra = ref(false);
function alScroll() {
    conSombra.value = window.scrollY > 4;
}

async function cerrarSesion() {
    await logout();
    router.visit('/');
}

// Contador de visitas (requisito web 7): registra esta página y muestra el total.
const visitas = ref(null);

onMounted(async () => {
    document.addEventListener('click', clickFuera);
    document.addEventListener('keydown', teclaEscape);
    window.addEventListener('scroll', alScroll, { passive: true });

    await iniciar();

    const pagina = (page.component || 'app').toLowerCase();
    try {
        const { data } = await api.post(`/visitas/${pagina}`);
        visitas.value = data.contador;
    } catch {
        /* el contador es no crítico */
    }
});
onUnmounted(() => {
    document.removeEventListener('click', clickFuera);
    document.removeEventListener('keydown', teclaEscape);
    window.removeEventListener('scroll', alScroll);
});
</script>

<template>
    <div class="layout">
        <a href="#contenido" class="sr-only">Saltar al contenido</a>

        <ToastHost />
        <ConfirmDialog />

        <header class="cabecera" :class="{ 'cabecera--flotante': conSombra }">
            <div class="contenedor cabecera__inner">
                <Link href="/" class="marca">
                    <span class="marca__icono" aria-hidden="true"><Coffee :size="26" :stroke-width="2" /></span>
                    <span class="marca__texto">Tu Café <small>Cotoca</small></span>
                </Link>

                <form class="buscador" role="search" @submit.prevent="buscar">
                    <label for="buscar" class="sr-only">Buscar en el menú</label>
                    <Search :size="17" class="buscador__lupa" aria-hidden="true" />
                    <input
                        id="buscar"
                        v-model="busqueda"
                        class="input buscador__input"
                        type="search"
                        placeholder="Buscar productos o categorías…"
                    />
                    <button class="buscador__enviar" type="submit" aria-label="Buscar">
                        <Search :size="16" />
                    </button>
                </form>

                <nav class="nav" aria-label="Principal">
                    <Link href="/catalogo" class="nav__link" :class="{ 'nav__link--activa': esActiva('/catalogo') }"
                          :aria-current="esActiva('/catalogo') ? 'page' : undefined">Menú</Link>

                    <Link href="/carrito" class="nav__carrito" :class="{ 'nav__carrito--activo': esActiva('/carrito') }" aria-label="Ver carrito">
                        <ShoppingCart :size="20" />
                        <span v-if="cantidadTotal" class="contador-badge">{{ cantidadTotal }}</span>
                    </Link>

                    <!-- Cuenta: un solo elemento que agrupa Mi cuenta + Salir -->
                    <template v-if="autenticado">
                        <div ref="userRef" class="usuario">
                            <button
                                type="button"
                                class="usuario__chip"
                                :class="{ 'usuario__chip--abierto': menuUser || esActiva('/home') }"
                                aria-haspopup="true"
                                :aria-expanded="menuUser"
                                @click="menuUser = !menuUser"
                            >
                                <UserCircle :size="18" /> {{ estado.usuario.nombre }}
                                <ChevronDown :size="14" class="usuario__flecha" :class="{ 'usuario__flecha--girada': menuUser }" />
                            </button>

                            <Transition name="acc">
                                <div v-if="menuUser" class="usuario__menu" role="menu">
                                    <Link href="/home" class="usuario__item" role="menuitem" @click="menuUser = false">
                                        <UserCircle :size="16" /> Mi cuenta
                                    </Link>
                                    <button type="button" class="usuario__item usuario__item--salir" role="menuitem" @click="cerrarSesion">
                                        <LogOut :size="16" /> Cerrar sesión
                                    </button>
                                </div>
                            </Transition>
                        </div>
                    </template>
                    <template v-else>
                        <Link href="/login" class="nav__link" :class="{ 'nav__link--activa': esActiva('/login') }">Ingresar</Link>
                        <Link href="/registro" class="btn btn--secundario">Crear cuenta</Link>
                    </template>

                    <!-- Accesibilidad: tema, letra y contraste en un panel desplegable -->
                    <div ref="accRef" class="acc">
                        <button
                            type="button"
                            class="acc__btn"
                            :class="{ 'acc__btn--abierto': panelAcc }"
                            aria-label="Opciones de accesibilidad y tema"
                            aria-haspopup="true"
                            :aria-expanded="panelAcc"
                            @click="panelAcc = !panelAcc"
                        >
                            <Accessibility :size="20" />
                        </button>

                        <Transition name="acc">
                            <div v-if="panelAcc" class="acc__panel" role="group" aria-label="Accesibilidad y tema">
                                <label class="acc__fila">
                                    <span class="fila" style="gap:.45rem;"><SunMoon :size="16" aria-hidden="true" /> Tema</span>
                                    <select v-model="tema" class="select select--mini" aria-label="Seleccionar tema">
                                        <option value="auto">Día/Noche (auto)</option>
                                        <option value="dia">Día</option>
                                        <option value="noche">Noche</option>
                                        <option value="ninos">Niños</option>
                                        <option value="jovenes">Jóvenes/Adultos</option>
                                    </select>
                                </label>

                                <div class="acc__fila" role="group" aria-label="Tamaño de letra">
                                    <span class="fila" style="gap:.45rem;"><Type :size="16" aria-hidden="true" /> Letra</span>
                                    <span class="fila" style="gap:.35rem;">
                                        <button class="btn btn--mini" type="button" @click="reducirFuente" aria-label="Reducir letra">A−</button>
                                        <span class="ctrl__valor">{{ fuente.toUpperCase() }}</span>
                                        <button class="btn btn--mini" type="button" @click="aumentarFuente" aria-label="Aumentar letra">A+</button>
                                    </span>
                                </div>

                                <button
                                    class="btn btn--mini fila"
                                    style="gap:.35rem; justify-content:center;"
                                    type="button"
                                    :aria-pressed="contraste === 'alto'"
                                    @click="alternarContraste"
                                >
                                    <Contrast :size="16" /> {{ contraste === 'alto' ? 'Contraste alto: activado' : 'Contraste alto' }}
                                </button>
                            </div>
                        </Transition>
                    </div>
                </nav>
            </div>
        </header>

        <main id="contenido" class="contenido">
            <div class="contenedor">
                <Breadcrumbs />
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
    transition: box-shadow var(--transicion);
}
.cabecera--flotante { box-shadow: 0 4px 16px rgba(0, 0, 0, .10); }
.cabecera__inner {
    display: flex; align-items: center; gap: 1.25rem;
    padding-top: .75rem; padding-bottom: .75rem; flex-wrap: wrap;
}
.marca { display: flex; align-items: center; gap: .5rem; font-weight: 800; font-size: 1.2rem; color: var(--color-texto); }
.marca:hover { text-decoration: none; }
.marca__icono { display: inline-flex; color: var(--color-primario); }
.marca__texto small { display: block; font-size: .65rem; letter-spacing: .15em; color: var(--color-texto-suave); text-transform: uppercase; }

/* Búsqueda: píldora con lupa adentro + botón naranja de enviar */
.buscador { position: relative; flex: 1 1 280px; max-width: 460px; }
.buscador__lupa {
    position: absolute; left: .85rem; top: 50%; transform: translateY(-50%);
    color: var(--color-texto-suave); pointer-events: none;
}
.buscador__input { width: 100%; padding-left: 2.35rem; padding-right: 3rem; border-radius: 999px; }
.buscador__enviar {
    position: absolute; right: 5px; top: 50%; transform: translateY(-50%);
    width: 32px; height: 32px; border: none; border-radius: 50%; cursor: pointer;
    display: inline-flex; align-items: center; justify-content: center;
    background: var(--color-primario); color: var(--color-primario-texto);
    transition: background var(--transicion);
}
.buscador__enviar:hover { background: var(--color-primario-hover); }

.nav { display: flex; align-items: center; gap: .9rem; }
.nav__link { font-weight: 600; color: var(--color-texto); display: inline-flex; align-items: center; position: relative; }
.nav__link--activa { color: var(--color-primario); }
.nav__link--activa::after {
    content: ''; position: absolute; left: 0; right: 0; bottom: -8px;
    height: 3px; border-radius: 2px; background: var(--color-primario);
}
.nav__carrito--activo { background: var(--color-superficie-alt); }

/* Chip de usuario con menú desplegable (Mi cuenta + Salir) */
.usuario { position: relative; }
.usuario__chip {
    display: inline-flex; align-items: center; gap: .45rem; cursor: pointer;
    padding: .45rem .85rem; border-radius: 999px;
    border: 1px solid var(--color-borde); background: var(--color-superficie);
    color: var(--color-texto); font-weight: 600; font-size: .95rem;
    transition: border-color var(--transicion), background var(--transicion);
}
.usuario__chip:hover, .usuario__chip--abierto { border-color: var(--color-primario); }
.usuario__flecha { transition: transform .15s ease; color: var(--color-texto-suave); }
.usuario__flecha--girada { transform: rotate(180deg); }
.usuario__menu {
    position: absolute; right: 0; top: calc(100% + 10px); min-width: 195px;
    background: var(--color-superficie); border: 1px solid var(--color-borde);
    border-radius: var(--radio); box-shadow: var(--sombra-fuerte);
    padding: .45rem; display: flex; flex-direction: column; gap: .15rem; z-index: 60;
}
.usuario__item {
    display: flex; align-items: center; gap: .55rem; width: 100%;
    padding: .55rem .7rem; border: none; border-radius: var(--radio-sm);
    background: none; color: var(--color-texto); font: inherit; font-weight: 600;
    cursor: pointer; text-align: left;
}
.usuario__item:hover { background: var(--color-superficie-alt); text-decoration: none; }
.usuario__item--salir { color: var(--color-error); }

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

/* Panel desplegable de accesibilidad */
.acc { position: relative; }
.acc__btn {
    width: 40px; height: 40px; border-radius: 50%; cursor: pointer;
    display: inline-flex; align-items: center; justify-content: center;
    border: none; background: transparent;
    color: var(--color-texto); transition: background var(--transicion), color var(--transicion);
}
.acc__btn:hover { background: var(--color-superficie-alt); }
.acc__btn--abierto { background: var(--color-superficie-alt); color: var(--color-primario); }
.acc__panel {
    position: absolute; right: 0; top: calc(100% + 10px); min-width: 258px;
    background: var(--color-superficie); border: 1px solid var(--color-borde);
    border-radius: var(--radio); box-shadow: var(--sombra-fuerte);
    padding: 1rem; display: flex; flex-direction: column; gap: .8rem; z-index: 60;
    font-size: .9rem;
}
.acc__fila { display: flex; align-items: center; justify-content: space-between; gap: .75rem; }
.acc-enter-active, .acc-leave-active { transition: opacity .15s ease, transform .15s ease; }
.acc-enter-from, .acc-leave-to { opacity: 0; transform: translateY(-4px); }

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
