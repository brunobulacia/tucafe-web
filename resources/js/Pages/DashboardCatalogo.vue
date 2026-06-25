<script setup>
import { ref, onMounted, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Pencil, Trash2 } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';
import { useConfirm, useToast } from '@/composables/useUI';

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

// Imagen del producto (subida).
const imagenFile = ref(null);
const imagenPreview = ref(null);
const inputImagen = ref(null);

function onImagenChange(e) {
    const file = e.target.files?.[0] ?? null;
    imagenFile.value = file;
    imagenPreview.value = file ? URL.createObjectURL(file) : imagenPreview.value;
}
function limpiarImagen() {
    imagenFile.value = null;
    imagenPreview.value = null;
    if (inputImagen.value) inputImagen.value.value = '';
}

const puedeCrear = computed(() => puede('catalogo', 'crear'));
const puedeEditar = computed(() => puede('catalogo', 'editar'));
const puedeEliminar = computed(() => puede('catalogo', 'eliminar'));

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
function editarProd(p) {
    formProd.value = {
        id: p.id, nombre: p.nombre, descripcion: p.descripcion ?? '',
        precio: p.precio, disponible: p.disponible, categoria_id: p.categoria_id,
    };
    erroresProd.value = {};
    imagenFile.value = null;
    imagenPreview.value = p.imagen_url ?? null;
    if (inputImagen.value) inputImagen.value.value = '';
}
function nuevoProd() {
    formProd.value = { id: null, nombre: '', descripcion: '', precio: '', disponible: true, categoria_id: categorias.value[0]?.id ?? '' };
    erroresProd.value = {};
    limpiarImagen();
}
async function guardarProd() {
    erroresProd.value = {};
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
        mensaje.value = 'Producto guardado.';
        nuevoProd();
        await cargar();
    } catch (e) {
        if (e.response?.status === 422) erroresProd.value = e.response.data.errors || {};
        else mensaje.value = e.response?.data?.message || 'Error al guardar.';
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

function precio(n) { return `Bs ${Number(n).toFixed(2)}`; }

onMounted(async () => {
    await iniciar();
    if (!autenticado.value || !puede('catalogo', 'ver')) {
        router.visit('/home');
        return;
    }
    nuevoProd();
    await cargar();
});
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
        <div v-show="tab === 'productos'" class="mt-2 grid-dos">
            <div class="card">
                <h3>{{ formProd.id ? 'Editar producto' : 'Nuevo producto' }}</h3>
                <fieldset :disabled="formProd.id ? !puedeEditar : !puedeCrear" style="border:0; padding:0;">
                    <div class="campo">
                        <label class="label">Nombre</label>
                        <input v-model="formProd.nombre" class="input" />
                        <p v-if="erroresProd.nombre" class="error-text">{{ erroresProd.nombre[0] }}</p>
                    </div>
                    <div class="campo">
                        <label class="label">Descripción</label>
                        <textarea v-model="formProd.descripcion" class="textarea" rows="2"></textarea>
                    </div>
                    <div class="fila" style="align-items:flex-start;">
                        <div class="campo" style="flex:1;">
                            <label class="label">Precio (Bs)</label>
                            <input v-model="formProd.precio" class="input" type="number" step="0.01" min="0" />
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
                        <label class="label">Imagen <span class="text-suave" style="font-weight:400;">(JPG, PNG o WEBP · máx 2 MB)</span></label>
                        <div class="fila" style="align-items:flex-start; gap:1rem;">
                            <div class="img-preview">
                                <img v-if="imagenPreview" :src="imagenPreview" alt="Vista previa" />
                                <span v-else class="text-suave" style="font-size:.8rem;">Sin imagen</span>
                            </div>
                            <div style="flex:1;">
                                <input ref="inputImagen" class="input" type="file"
                                       accept="image/jpeg,image/png,image/webp" @change="onImagenChange" />
                                <button v-if="imagenPreview" type="button" class="btn btn--mini btn--secundario mt-1" @click="limpiarImagen">
                                    Quitar imagen
                                </button>
                                <p v-if="erroresProd.imagen" class="error-text">{{ erroresProd.imagen[0] }}</p>
                            </div>
                        </div>
                    </div>
                    <label class="fila" style="gap:.5rem;">
                        <input v-model="formProd.disponible" type="checkbox" /> Disponible
                    </label>
                    <div class="fila mt-2">
                        <button class="btn" @click="guardarProd">{{ formProd.id ? 'Actualizar' : 'Crear' }}</button>
                        <button v-if="formProd.id" class="btn btn--secundario" @click="nuevoProd">Cancelar</button>
                    </div>
                </fieldset>
            </div>

            <div class="card" style="overflow-x:auto;">
                <table class="tabla">
                    <thead>
                        <tr><th></th><th>Producto</th><th>Categoría</th><th>Precio</th><th>Estado</th><th></th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="p in productos" :key="p.id">
                            <td>
                                <img v-if="p.imagen_url" :src="p.imagen_url" :alt="p.nombre" class="thumb" />
                                <span v-else class="thumb thumb--vacio"></span>
                            </td>
                            <td>{{ p.nombre }}</td>
                            <td>{{ p.categoria?.nombre }}</td>
                            <td>{{ precio(p.precio) }}</td>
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
    </AppLayout>
</template>

<style scoped>
.grid-dos { display: grid; grid-template-columns: 360px 1fr; gap: 1.25rem; align-items: start; }
.btn--mini { padding: .3rem .6rem; font-size: .85rem; }
@media (max-width: 820px) { .grid-dos { grid-template-columns: 1fr; } }

.img-preview {
    width: 88px; height: 88px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center; text-align: center;
    border: 1px dashed var(--color-borde); border-radius: var(--radio-sm);
    overflow: hidden; background: var(--color-superficie-alt);
}
.img-preview img { width: 100%; height: 100%; object-fit: cover; }

.thumb {
    width: 46px; height: 46px; border-radius: 8px; object-fit: cover; display: block;
    background: var(--color-superficie-alt); border: 1px solid var(--color-borde);
}
.thumb--vacio { display: inline-block; }
</style>
