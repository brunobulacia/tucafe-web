<script setup>
import { ref, onMounted, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Pencil } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import api from '@/composables/useApi';
import { useAuth } from '@/composables/useAuth';

const { iniciar, autenticado, puede } = useAuth();

const usuarios = ref([]);
const roles = ref([]);
const busqueda = ref('');
const mensaje = ref('');
const errores = ref({});

const formVacio = () => ({
    id: null, nombre: '', apellido: '', ci: '', telefono: '',
    correo: '', rol_id: '', password: '', activo: true,
});
const form = ref(formVacio());

const puedeCrear = computed(() => puede('usuarios', 'crear'));
const puedeEditar = computed(() => puede('usuarios', 'editar'));

async function cargar() {
    const { data } = await api.get('/admin/usuarios', { params: busqueda.value ? { q: busqueda.value } : {} });
    usuarios.value = data;
}

function nuevo() { form.value = formVacio(); form.value.rol_id = roles.value[0]?.id ?? ''; errores.value = {}; }
function editar(u) {
    form.value = { ...u, password: '' };
    errores.value = {};
}

async function guardar() {
    errores.value = {};
    try {
        if (form.value.id) {
            await api.put(`/admin/usuarios/${form.value.id}`, form.value);
        } else {
            await api.post('/admin/usuarios', form.value);
        }
        mensaje.value = 'Usuario guardado.';
        nuevo();
        await cargar();
    } catch (e) {
        if (e.response?.status === 422) errores.value = e.response.data.errors || {};
        else mensaje.value = e.response?.data?.message || 'Error al guardar.';
    }
}

async function toggleActivo(u) {
    try {
        await api.patch(`/admin/usuarios/${u.id}/activo`);
        await cargar();
    } catch (e) {
        mensaje.value = e.response?.data?.message || 'No se pudo cambiar el estado.';
    }
}

onMounted(async () => {
    await iniciar();
    if (!autenticado.value || !puede('usuarios', 'ver')) {
        router.visit('/home');
        return;
    }
    const { data } = await api.get('/admin/roles');
    roles.value = data;
    nuevo();
    await cargar();
});
</script>

<template>
    <Head title="Usuarios" />
    <AppLayout titulo="Gestión de Usuarios">
        <p v-if="mensaje" class="alerta alerta--exito" role="status">{{ mensaje }}</p>

        <div class="grid-dos mt-2">
            <!-- Formulario -->
            <div class="card">
                <h3>{{ form.id ? 'Editar usuario' : 'Nuevo usuario' }}</h3>
                <fieldset :disabled="form.id ? !puedeEditar : !puedeCrear" style="border:0; padding:0;">
                    <div class="fila" style="align-items:flex-start; gap:.75rem;">
                        <div class="campo" style="flex:1;">
                            <label class="label">Nombre</label>
                            <input v-model="form.nombre" class="input" />
                            <p v-if="errores.nombre" class="error-text">{{ errores.nombre[0] }}</p>
                        </div>
                        <div class="campo" style="flex:1;">
                            <label class="label">Apellido</label>
                            <input v-model="form.apellido" class="input" />
                            <p v-if="errores.apellido" class="error-text">{{ errores.apellido[0] }}</p>
                        </div>
                    </div>
                    <div class="fila" style="align-items:flex-start; gap:.75rem;">
                        <div class="campo" style="flex:1;">
                            <label class="label">CI</label>
                            <input v-model="form.ci" class="input" />
                            <p v-if="errores.ci" class="error-text">{{ errores.ci[0] }}</p>
                        </div>
                        <div class="campo" style="flex:1;">
                            <label class="label">Teléfono</label>
                            <input v-model="form.telefono" class="input" />
                        </div>
                    </div>
                    <div class="campo">
                        <label class="label">Correo</label>
                        <input v-model="form.correo" class="input" type="email" />
                        <p v-if="errores.correo" class="error-text">{{ errores.correo[0] }}</p>
                    </div>
                    <div class="fila" style="align-items:flex-start; gap:.75rem;">
                        <div class="campo" style="flex:1;">
                            <label class="label">Rol</label>
                            <select v-model="form.rol_id" class="select">
                                <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.nombre }}</option>
                            </select>
                            <p v-if="errores.rol_id" class="error-text">{{ errores.rol_id[0] }}</p>
                        </div>
                        <div class="campo" style="flex:1;">
                            <label class="label">{{ form.id ? 'Nueva contraseña (opcional)' : 'Contraseña' }}</label>
                            <input v-model="form.password" class="input" type="password" autocomplete="new-password" />
                            <p v-if="errores.password" class="error-text">{{ errores.password[0] }}</p>
                        </div>
                    </div>
                    <label class="fila" style="gap:.5rem;">
                        <input v-model="form.activo" type="checkbox" /> Activo
                    </label>
                    <div class="fila mt-2">
                        <button class="btn" @click="guardar">{{ form.id ? 'Actualizar' : 'Crear' }}</button>
                        <button v-if="form.id" class="btn btn--secundario" @click="nuevo">Cancelar</button>
                    </div>
                </fieldset>
            </div>

            <!-- Tabla -->
            <div class="card" style="overflow-x:auto;">
                <div class="fila mb-2" style="gap:.5rem;">
                    <input v-model="busqueda" class="input" placeholder="Buscar por nombre, CI o correo…" @keyup.enter="cargar" />
                    <button class="btn btn--secundario" @click="cargar">Buscar</button>
                </div>
                <table class="tabla">
                    <thead><tr><th>Usuario</th><th>CI</th><th>Rol</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                        <tr v-for="u in usuarios" :key="u.id">
                            <td>{{ u.nombre }} {{ u.apellido }}<br><small class="text-suave">{{ u.correo }}</small></td>
                            <td>{{ u.ci }}</td>
                            <td><span class="badge">{{ u.rol }}</span></td>
                            <td>
                                <button class="badge" :class="u.activo ? 'badge--exito' : 'badge--error'"
                                        :disabled="!puedeEditar" @click="toggleActivo(u)">
                                    {{ u.activo ? 'Activo' : 'Inactivo' }}
                                </button>
                            </td>
                            <td>
                                <button class="btn btn--mini btn--secundario" aria-label="Editar" :disabled="!puedeEditar" @click="editar(u)"><Pencil :size="15" /></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.grid-dos { display: grid; grid-template-columns: 420px 1fr; gap: 1.25rem; align-items: start; }
.btn--mini { padding: .3rem .6rem; font-size: .85rem; }
.mb-2 { margin-bottom: 1rem; }
@media (max-width: 860px) { .grid-dos { grid-template-columns: 1fr; } }
</style>
