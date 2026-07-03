<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Pencil, Trash2, Plus, Search, ImagePlus, X, ArrowUp, ArrowDown, ArrowUpDown } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';
import { useConfirm, useToast } from '@/composables/useUI';
import { precioBs } from '@/constants';

const { iniciar, autenticado, puede } = useAuth();
const { confirmar } = useConfirm();
const toast = useToast();

const categorias = ref([]);
const productos = ref([]);
const tab = ref('productos');
const mensaje = ref('');

// --- formularios ---
const formCat = ref({ id: null, nombre: '', descripcion: '', activa: true });
const formProd = ref({ id: null, nombre: '', descripcion: '', precio: '', disponible: true, categoria_id: '' });
const erroresCat = ref({});
const erroresProd = ref({});

// Modal de producto (crear/editar)
const modalAbierto = ref(false);
const guardando = ref(false);

// Imagen del producto (subida + arrastre).
const imagenFile = ref(null);
const imagenPreview = ref(null);
const inputImagen = ref(null);
const arrastrando = ref(false);

function setImagen(file) {
    if (!file) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        erroresProd.value = { ...erroresProd.value, imagen: ['Solo JPG, PNG o WEBP.'] };
        return;
    }
    if (file.size > 2 * 1024 * 1024) {
        erroresProd.value = { ...erroresProd.value, imagen: ['La imagen no puede pesar más de 2 MB.'] };
        return;
    }
    const { imagen, ...resto } = erroresProd.value;
    erroresProd.value = resto;
    imagenFile.value = file;
    imagenPreview.value = URL.createObjectURL(file);
}
function onImagenChange(e) {
    setImagen(e.target.files?.[0] ?? null);
}
function onDrop(e) {
    arrastrando.value = false;
    setImagen(e.dataTransfer?.files?.[0] ?? null);
}
function limpiarImagen() {
    imagenFile.value = null;
    imagenPreview.value = null;
    if (inputImagen.value) inputImagen.value.value = '';
}

const puedeCrear = computed(() => puede('catalogo', 'crear'));
const puedeEditar = computed(() => puede('catalogo', 'editar'));
const puedeEliminar = computed(() => puede('catalogo', 'eliminar'));

// --- búsqueda / filtros / orden de la tabla ---
const busqueda = ref('');
const filtroCategoria = ref('');
const filtroEstado = ref('');
const orden = ref({ campo: 'nombre', dir: 1 });

function valorOrden(p, campo) {
    if (campo === 'precio') return Number(p.precio);
    if (campo === 'categoria') return (p.categoria?.nombre ?? '').toLowerCase();
    return String(p[campo] ?? '').toLowerCase();
}
const productosFiltrados = computed(() => {
    let lista = productos.value;
    const q = busqueda.value.trim().toLowerCase();
    if (q) lista = lista.filter((p) => p.nombre.toLowerCase().includes(q) || (p.descripcion ?? '').toLowerCase().includes(q));
    if (filtroCategoria.value) lista = lista.filter((p) => p.categoria_id === Number(filtroCategoria.value));
    if (filtroEstado.value !== '') lista = lista.filter((p) => !!p.disponible === (filtroEstado.value === '1'));
    const { campo, dir } = orden.value;
    return [...lista].sort((a, b) => {
        const va = valorOrden(a, campo);
        const vb = valorOrden(b, campo);
        return (va > vb ? 1 : va < vb ? -1 : 0) * dir;
    });
});
function ordenarPor(campo) {
    if (orden.value.campo === campo) orden.value.dir *= -1;
    else orden.value = { campo, dir: 1 };
}
function limpiarFiltros() {
    busqueda.value = '';
    filtroCategoria.value = '';
    filtroEstado.value = '';
}
const hayFiltros = computed(() => busqueda.value || filtroCategoria.value || filtroEstado.value !== '');

async function cargar() {
    const [c, p] = await Promise.all([
        api.get('/admin/categorias'),
        api.get('/admin/productos'),
    ]);
    categorias.value = c.data;
    productos.value = p.data;
}

/* ---------------- Categorías ---------------- */
function editarCat(cat) {
    formCat.value = { id: cat.id, nombre: cat.nombre, descripcion: cat.descripcion ?? '', activa: cat.activa };
    erroresCat.value = {};
}
function nuevaCat() {
    formCat.value = { id: null, nombre: '', descripcion: '', activa: true };
    erroresCat.value = {};
}
async function guardarCat() {
    erroresCat.value = {};
    try {
        if (formCat.value.id) {
            await api.put(`/admin/categorias/${formCat.value.id}`, formCat.value);
        } else {
            await api.post('/admin/categorias', formCat.value);
        }
        mensaje.value = 'Categoría guardada.';
        nuevaCat();
        await cargar();
    } catch (e) {
        if (e.response?.status === 422) erroresCat.value = e.response.data.errors || {};
        else mensaje.value = e.response?.data?.message || 'Error al guardar.';
    }
}
async function eliminarCat(cat) {
    const ok = await confirmar({
        titulo: 'Eliminar categoría',
        mensaje: `¿Seguro que querés eliminar la categoría "${cat.nombre}"?`,
        confirmarTexto: 'Eliminar',
        peligro: true,
    });
    if (!ok) return;
    try {
        await api.delete(`/admin/categorias/${cat.id}`);
        toast.exito('Categoría eliminada.');
        await cargar();
    } catch (e) {
        toast.error(e.response?.data?.message || 'No se pudo eliminar.');
    }
}

/* ---------------- Productos ---------------- */
function abrirNuevo() {
    formProd.value = { id: null, nombre: '', descripcion: '', precio: '', disponible: true, categoria_id: categorias.value[0]?.id ?? '' };
    erroresProd.value = {};
    limpiarImagen();
    modalAbierto.value = true;
}
function editarProd(p) {
    formProd.value = {
        id: p.id, nombre: p.nombre, descripcion: p.descripcion ?? '',
        precio: p.precio, disponible: p.disponible, categoria_id: p.categoria_id,
    };
    erroresProd.value = {};
    imagenFile.value = null;
    imagenPreview.value = p.imagen_url ?? null;
    if (inputImagen.value) inputImagen.value.value = '';
    modalAbierto.value = true;
}
function cerrarModal() {
    modalAbierto.value = false;
}
async function guardarProd() {
    erroresProd.value = {};
    guardando.value = true;
    try {
        const fd = new FormData();
        fd.append('nombre', formProd.value.nombre ?? '');
        fd.append('descripcion', formProd.value.descripcion ?? '');
        fd.append('precio', formProd.value.precio ?? '');
        fd.append('categoria_id', formProd.value.categoria_id ?? '');
        fd.append('disponible', formProd.value.disponible ? '1' : '0');
        if (imagenFile.value) fd.append('imagen', imagenFile.value);

        if (formProd.value.id) {
            fd.append('_method', 'PUT'); // method spoofing: multipart no viaja en PUT real
            await api.post(`/admin/productos/${formProd.value.id}`, fd);
        } else {
            await api.post('/admin/productos', fd);
        }
        toast.exito(formProd.value.id ? 'Producto actualizado.' : 'Producto creado.');
        cerrarModal();
        await cargar();
    } catch (e) {
        if (e.response?.status === 422) erroresProd.value = e.response.data.errors || {};
        else toast.error(e.response?.data?.message || 'Error al guardar.');
    } finally {
        guardando.value = false;
    }
}
async function toggleProd(p) {
    await api.patch(`/admin/productos/${p.id}/disponible`);
    await cargar();
}
async function eliminarProd(p) {
    const ok = await confirmar({
        titulo: 'Eliminar producto',
        mensaje: `¿Seguro que querés eliminar "${p.nombre}"?`,
        confirmarTexto: 'Eliminar',
        peligro: true,
    });
    if (!ok) return;
    try {
        const { data } = await api.delete(`/admin/productos/${p.id}`);
        toast.exito(data.message || 'Producto eliminado.');
        await cargar();
    } catch (e) {
        toast.error(e.response?.data?.message || 'No se pudo eliminar.');
    }
}

// Cerrar el modal con Escape.
function onKeydown(e) {
    if (e.key === 'Escape' && modalAbierto.value) cerrarModal();
}
onMounted(async () => {
    document.addEventListener('keydown', onKeydown);
    await iniciar();
    if (!autenticado.value || !puede('catalogo', 'ver')) {
        router.visit('/home');
        return;
    }
    await cargar();
});
onUnmounted(() => document.removeEventListener('keydown', onKeydown));
</script>

<template>
    <Head title="Catálogo" />
    <AppLayout titulo="Gestión de Catálogo y Menú">
        <p v-if="mensaje" class="alerta alerta--exito" role="status">{{ mensaje }}</p>

        <div class="fila mt-1">
            <button class="btn" :class="{ 'btn--secundario': tab !== 'productos' }" @click="tab = 'productos'">Productos</button>
            <button class="btn" :class="{ 'btn--secundario': tab !== 'categorias' }" @click="tab = 'categorias'">Categorías</button>
        </div>

        <!-- ======================= PRODUCTOS ======================= -->
        <div v-show="tab === 'productos'" class="mt-2">
            <!-- Barra de herramientas: búsqueda + filtros + crear -->
            <div class="card herramientas">
                <div class="buscador">
                    <Search :size="16" class="buscador__icono" />
                    <input v-model="busqueda" class="input buscador__input" type="search"
                           placeholder="Buscar por nombre o descripción…" aria-label="Buscar producto" />
                </div>
                <select v-model="filtroCategoria" class="select" aria-label="Filtrar por categoría">
                    <option value="">Todas las categorías</option>
                    <option v-for="c in categorias" :key="c.id" :value="c.id">{{ c.nombre }}</option>
                </select>
                <select v-model="filtroEstado" class="select" aria-label="Filtrar por estado">
                    <option value="">Todos los estados</option>
                    <option value="1">Disponible</option>
                    <option value="0">No disponible</option>
                </select>
                <button v-if="hayFiltros" class="btn btn--secundario btn--mini" @click="limpiarFiltros">Limpiar</button>
                <span class="text-suave contador">{{ productosFiltrados.length }} de {{ productos.length }}</span>
                <button v-if="puedeCrear" class="btn fila" style="gap:.4rem; margin-left:auto;" @click="abrirNuevo">
                    <Plus :size="16" /> Nuevo producto
                </button>
            </div>

            <div class="card mt-2" style="overflow-x:auto;">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th></th>
                            <th><button class="th-orden" @click="ordenarPor('nombre')">Producto
                                <ArrowUp v-if="orden.campo === 'nombre' && orden.dir === 1" :size="13" />
                                <ArrowDown v-else-if="orden.campo === 'nombre'" :size="13" />
                                <ArrowUpDown v-else :size="13" class="th-orden__neutro" /></button></th>
                            <th><button class="th-orden" @click="ordenarPor('categoria')">Categoría
                                <ArrowUp v-if="orden.campo === 'categoria' && orden.dir === 1" :size="13" />
                                <ArrowDown v-else-if="orden.campo === 'categoria'" :size="13" />
                                <ArrowUpDown v-else :size="13" class="th-orden__neutro" /></button></th>
                            <th><button class="th-orden" @click="ordenarPor('precio')">Precio
                                <ArrowUp v-if="orden.campo === 'precio' && orden.dir === 1" :size="13" />
                                <ArrowDown v-else-if="orden.campo === 'precio'" :size="13" />
                                <ArrowUpDown v-else :size="13" class="th-orden__neutro" /></button></th>
                            <th>Estado</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="p in productosFiltrados" :key="p.id">
                            <td>
                                <img v-if="p.imagen_url" :src="p.imagen_url" :alt="p.nombre" class="thumb" />
                                <span v-else class="thumb thumb--vacio"></span>
                            </td>
                            <td>
                                <strong>{{ p.nombre }}</strong>
                                <div v-if="p.descripcion" class="text-suave" style="font-size:.82rem;">{{ p.descripcion }}</div>
                            </td>
                            <td>{{ p.categoria?.nombre }}</td>
                            <td>{{ precioBs(p.precio) }}</td>
                            <td>
                                <button class="badge" :class="p.disponible ? 'badge--exito' : 'badge--error'"
                                        :disabled="!puedeEditar" @click="toggleProd(p)">
                                    {{ p.disponible ? 'Disponible' : 'No disp.' }}
                                </button>
                            </td>
                            <td class="fila" style="gap:.4rem;">
                                <button class="btn btn--mini btn--secundario" aria-label="Editar" :disabled="!puedeEditar" @click="editarProd(p)"><Pencil :size="15" /></button>
                                <button class="btn btn--mini btn--secundario" aria-label="Eliminar" :disabled="!puedeEliminar" @click="eliminarProd(p)"><Trash2 :size="15" /></button>
                            </td>
                        </tr>
                        <tr v-if="!productosFiltrados.length">
                            <td colspan="6" class="text-suave text-center" style="padding:2rem;">
                                {{ hayFiltros ? 'Ningún producto coincide con los filtros.' : 'Todavía no hay productos.' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ======================= CATEGORÍAS ======================= -->
        <div v-show="tab === 'categorias'" class="mt-2 grid-dos">
            <div class="card">
                <h3>{{ formCat.id ? 'Editar categoría' : 'Nueva categoría' }}</h3>
                <fieldset :disabled="formCat.id ? !puedeEditar : !puedeCrear" style="border:0; padding:0;">
                    <div class="campo">
                        <label class="label">Nombre</label>
                        <input v-model="formCat.nombre" class="input" />
                        <p v-if="erroresCat.nombre" class="error-text">{{ erroresCat.nombre[0] }}</p>
                    </div>
                    <div class="campo">
                        <label class="label">Descripción</label>
                        <input v-model="formCat.descripcion" class="input" />
                    </div>
                    <label class="fila" style="gap:.5rem;">
                        <input v-model="formCat.activa" type="checkbox" /> Activa
                    </label>
                    <div class="fila mt-2">
                        <button class="btn" @click="guardarCat">{{ formCat.id ? 'Actualizar' : 'Crear' }}</button>
                        <button v-if="formCat.id" class="btn btn--secundario" @click="nuevaCat">Cancelar</button>
                    </div>
                </fieldset>
            </div>

            <div class="card" style="overflow-x:auto;">
                <table class="tabla">
                    <thead><tr><th>Categoría</th><th>Productos</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                        <tr v-for="c in categorias" :key="c.id">
                            <td>{{ c.nombre }}</td>
                            <td>{{ c.productos_count }}</td>
                            <td><span class="badge" :class="c.activa ? 'badge--exito' : 'badge--error'">{{ c.activa ? 'Activa' : 'Inactiva' }}</span></td>
                            <td class="fila" style="gap:.4rem;">
                                <button class="btn btn--mini btn--secundario" aria-label="Editar" :disabled="!puedeEditar" @click="editarCat(c)"><Pencil :size="15" /></button>
                                <button class="btn btn--mini btn--secundario" aria-label="Eliminar" :disabled="!puedeEliminar" @click="eliminarCat(c)"><Trash2 :size="15" /></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ======================= MODAL PRODUCTO ======================= -->
        <Transition name="modal">
            <div v-if="modalAbierto" class="modal-overlay" @click.self="cerrarModal">
                <div class="modal-prod" role="dialog" aria-modal="true" :aria-label="formProd.id ? 'Editar producto' : 'Nuevo producto'">
                    <div class="fila-entre">
                        <h3 style="margin:0;">{{ formProd.id ? 'Editar producto' : 'Nuevo producto' }}</h3>
                        <button class="btn btn--mini btn--secundario" aria-label="Cerrar" @click="cerrarModal"><X :size="16" /></button>
                    </div>

                    <div class="campo mt-2">
                        <label class="label">Nombre</label>
                        <input v-model="formProd.nombre" class="input" placeholder="Ej. Capuchino" />
                        <p v-if="erroresProd.nombre" class="error-text">{{ erroresProd.nombre[0] }}</p>
                    </div>
                    <div class="campo">
                        <label class="label">Descripción</label>
                        <textarea v-model="formProd.descripcion" class="textarea" rows="2" placeholder="Breve descripción para el menú"></textarea>
                    </div>
                    <div class="fila" style="align-items:flex-start;">
                        <div class="campo" style="flex:1;">
                            <label class="label">Precio (Bs)</label>
                            <input v-model="formProd.precio" class="input" type="number" step="0.01" min="0" placeholder="0.00" />
                            <p v-if="erroresProd.precio" class="error-text">{{ erroresProd.precio[0] }}</p>
                        </div>
                        <div class="campo" style="flex:1;">
                            <label class="label">Categoría</label>
                            <select v-model="formProd.categoria_id" class="select">
                                <option v-for="c in categorias" :key="c.id" :value="c.id">{{ c.nombre }}</option>
                            </select>
                            <p v-if="erroresProd.categoria_id" class="error-text">{{ erroresProd.categoria_id[0] }}</p>
                        </div>
                    </div>

                    <div class="campo">
                        <label class="label">Imagen</label>
                        <div class="dropzone" :class="{ 'dropzone--activa': arrastrando, 'dropzone--con-img': imagenPreview }"
                             role="button" tabindex="0" aria-label="Subir imagen"
                             @dragover.prevent="arrastrando = true" @dragleave="arrastrando = false"
                             @drop.prevent="onDrop" @click="inputImagen?.click()" @keydown.enter="inputImagen?.click()">
                            <input ref="inputImagen" type="file" class="sr-only" tabindex="-1"
                                   accept="image/jpeg,image/png,image/webp" @change="onImagenChange" />
                            <template v-if="imagenPreview">
                                <img :src="imagenPreview" alt="Vista previa" class="dropzone__img" />
                                <div class="dropzone__acciones">
                                    <span class="text-suave" style="font-size:.82rem;">Clic o arrastrá para cambiar</span>
                                    <button type="button" class="btn btn--mini btn--secundario" @click.stop="limpiarImagen">
                                        <span class="fila" style="gap:.3rem;"><Trash2 :size="13" /> Quitar</span>
                                    </button>
                                </div>
                            </template>
                            <template v-else>
                                <ImagePlus :size="28" class="text-suave" />
                                <p style="margin:.4rem 0 0; font-weight:600;">Arrastrá una imagen o hacé clic</p>
                                <small class="text-suave">JPG, PNG o WEBP · máx 2 MB</small>
                            </template>
                        </div>
                        <p v-if="erroresProd.imagen" class="error-text">{{ erroresProd.imagen[0] }}</p>
                    </div>

                    <label class="fila" style="gap:.5rem;">
                        <input v-model="formProd.disponible" type="checkbox" /> Disponible en el menú
                    </label>

                    <div class="fila mt-2" style="justify-content:flex-end;">
                        <button class="btn btn--secundario" @click="cerrarModal">Cancelar</button>
                        <button class="btn" :disabled="guardando" @click="guardarProd">
                            {{ guardando ? 'Guardando…' : (formProd.id ? 'Actualizar' : 'Crear producto') }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </AppLayout>
</template>

<style scoped>
.grid-dos { display: grid; grid-template-columns: 360px 1fr; gap: 1.25rem; align-items: start; }
.btn--mini { padding: .3rem .6rem; font-size: .85rem; }
@media (max-width: 820px) { .grid-dos { grid-template-columns: 1fr; } }

/* Barra de herramientas */
.herramientas { display: flex; flex-wrap: wrap; gap: .6rem; align-items: center; padding: .8rem 1rem; }
.herramientas .select { width: auto; }
.buscador { position: relative; flex: 1 1 220px; min-width: 180px; }
.buscador__icono { position: absolute; left: .65rem; top: 50%; transform: translateY(-50%); color: var(--color-texto-suave); pointer-events: none; }
.buscador__input { padding-left: 2.1rem; width: 100%; }
.contador { font-size: .85rem; white-space: nowrap; }

/* Encabezados ordenables */
.th-orden {
    display: inline-flex; align-items: center; gap: .3rem;
    background: none; border: none; padding: 0; cursor: pointer;
    color: inherit; font: inherit; text-transform: inherit; letter-spacing: inherit;
}
.th-orden:hover { color: var(--color-texto); }
.th-orden__neutro { opacity: .45; }

.thumb {
    width: 46px; height: 46px; border-radius: 8px; object-fit: cover; display: block;
    background: var(--color-superficie-alt); border: 1px solid var(--color-borde);
}
.thumb--vacio { display: inline-block; }

/* Modal de producto */
.modal-overlay {
    position: fixed; inset: 0; z-index: 120;
    background: rgba(0, 0, 0, 0.45);
    display: flex; align-items: center; justify-content: center; padding: 1rem;
}
.modal-prod {
    background: var(--color-superficie); color: var(--color-texto);
    border: 1px solid var(--color-borde); border-radius: var(--radio);
    box-shadow: var(--sombra-fuerte); padding: 1.5rem;
    width: 100%; max-width: 520px; max-height: 92vh; overflow-y: auto;
}
.modal-enter-active, .modal-leave-active { transition: opacity .2s ease; }
.modal-enter-active .modal-prod, .modal-leave-active .modal-prod { transition: transform .2s ease; }
.modal-enter-from, .modal-leave-to { opacity: 0; }
.modal-enter-from .modal-prod, .modal-leave-to .modal-prod { transform: scale(.94); }

/* Zona de imagen (clic o arrastre) */
.dropzone {
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    text-align: center; padding: 1.1rem; cursor: pointer;
    border: 2px dashed var(--color-borde); border-radius: var(--radio-sm);
    background: var(--color-superficie-alt);
    transition: border-color var(--transicion), background var(--transicion);
}
.dropzone:hover, .dropzone--activa { border-color: var(--color-primario); }
.dropzone--activa { background: color-mix(in srgb, var(--color-primario) 8%, transparent); }
.dropzone--con-img { flex-direction: row; gap: 1rem; justify-content: flex-start; text-align: left; }
.dropzone__img {
    width: 84px; height: 84px; flex-shrink: 0; object-fit: cover;
    border-radius: var(--radio-sm); border: 1px solid var(--color-borde); background: var(--color-superficie);
}
.dropzone__acciones { display: flex; flex-direction: column; gap: .45rem; align-items: flex-start; }
</style>
