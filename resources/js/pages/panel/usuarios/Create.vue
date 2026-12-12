<script setup lang="ts">
import PanelLayout from '@/components/panel/PanelLayout.vue';
import { formulario } from '@/lib/estilos';
import { Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    usuario: { name: string; rol: string };
    roles: { id: number; descripcion: string }[];
    tiposPersona: { id: number; descripcion: string }[];
}>();

const form = useForm({
    nombre: '',
    apellido: '',
    ci: '',
    celular: '',
    tipo_persona_id: '' as number | string,
    email: '',
    password: '',
    role_id: '' as number | string,
    foto: null as File | null,
});

// Rol que corresponde a cada tipo de persona (por su descripción).
const rolPorTipo: Record<string, string> = {
    estudiante: 'Estudiante',
    director: 'Director',
    empresa: 'Cliente',
    particular: 'Cliente',
};

// Para autoridad hay dos opciones posibles: se elige manualmente entre estas.
const rolesAutoridad = ['Decano', 'Director'];

// Tipos que se muestran en el formulario (se oculta "administrativo").
const tiposVisibles = computed(() => props.tiposPersona.filter((t) => t.descripcion !== 'administrativo'));

const tipoSeleccionado = computed(
    () => props.tiposPersona.find((t) => t.id === Number(form.tipo_persona_id))?.descripcion ?? '',
);
const esEmpresa = computed(() => tipoSeleccionado.value === 'empresa');
const esAutoridad = computed(() => tipoSeleccionado.value === 'autoridad');

const rolesDisponibles = computed(() =>
    esAutoridad.value ? props.roles.filter((r) => rolesAutoridad.includes(r.descripcion)) : props.roles,
);

watch(
    () => form.tipo_persona_id,
    () => {
        const nombreRol = rolPorTipo[tipoSeleccionado.value];

        if (nombreRol) {
            form.role_id = props.roles.find((r) => r.descripcion === nombreRol)?.id ?? '';
        } else if (esAutoridad.value) {
            form.role_id = '';
        }
    },
);

// Primera letra de cada palabra en mayúscula (incluye el segundo nombre). No cambia el resto.
function capitalizar(texto: string): string {
    return texto.replace(/(^|\s)(\p{L})/gu, (_, espacio: string, letra: string) => espacio + letra.toUpperCase());
}

const vistaPrevia = ref<string | null>(null);

function alElegirFoto(evento: Event) {
    const archivo = (evento.target as HTMLInputElement).files?.[0] ?? null;

    form.foto = archivo;
    vistaPrevia.value = archivo ? URL.createObjectURL(archivo) : null;
}

function guardar() {
    form.nombre = capitalizar(form.nombre.trim());
    form.apellido = capitalizar(form.apellido.trim());
    form.post('/panel/usuarios', { forceFormData: true });
}
</script>

<template>
    <PanelLayout titulo="Nuevo usuario" :usuario="usuario">
        <div class="mb-6">
            <Link href="/panel/usuarios" class="text-sm font-medium text-texto-suave hover:text-[var(--primario)]">
                ← Volver a usuarios
            </Link>
        </div>

        <form class="grid max-w-5xl gap-6 xl:grid-cols-3" @submit.prevent="guardar">
            <!-- Foto -->
            <section :class="[formulario.tarjeta, 'self-start xl:row-span-2']">
                <h2 :class="formulario.titulo">Foto</h2>
                <p :class="formulario.subtitulo">Opcional. Se muestra en la lista de usuarios.</p>

                <div class="mt-6 flex flex-col items-center gap-4">
                    <img
                        v-if="vistaPrevia"
                        :src="vistaPrevia"
                        alt="Vista previa de la foto"
                        class="h-28 w-28 rounded-full object-cover ring-4 ring-borde"
                    />
                    <div
                        v-else
                        class="flex h-28 w-28 items-center justify-center rounded-full bg-fondo text-sm text-texto-suave ring-4 ring-slate-50"
                    >
                        Sin foto
                    </div>

                    <label
                        class="w-full cursor-pointer rounded-lg border border-dashed border-borde px-4 py-3 text-center text-sm font-medium text-texto-suave hover:border-[var(--primario)] hover:bg-fondo"
                    >
                        Elegir imagen
                        <input type="file" accept="image/*" class="sr-only" @change="alElegirFoto" />
                    </label>
                    <p v-if="form.errors.foto" :class="formulario.error">{{ form.errors.foto }}</p>
                </div>
            </section>

            <!-- Datos personales -->
            <section :class="[formulario.tarjeta, 'xl:col-span-2']">
                <h2 :class="formulario.titulo">Datos personales</h2>
                <p :class="formulario.subtitulo">Información de la persona registrada en la facultad.</p>

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="nombre" :class="formulario.etiqueta">Nombre <span class="text-red-600">*</span></label>
                        <input
                            id="nombre"
                            v-model="form.nombre"
                            type="text"
                            :class="formulario.campo"
                            @blur="form.nombre = capitalizar(form.nombre)"
                        />
                        <p v-if="form.errors.nombre" :class="formulario.error">{{ form.errors.nombre }}</p>
                    </div>

                    <div>
                        <label for="apellido" :class="formulario.etiqueta">Apellido <span class="text-red-600">*</span></label>
                        <input
                            id="apellido"
                            v-model="form.apellido"
                            type="text"
                            :class="formulario.campo"
                            @blur="form.apellido = capitalizar(form.apellido)"
                        />
                        <p v-if="form.errors.apellido" :class="formulario.error">{{ form.errors.apellido }}</p>
                    </div>

                    <div>
                        <label for="ci" :class="formulario.etiqueta">{{ esEmpresa ? 'NIT' : 'CI' }} <span class="text-red-600">*</span></label>
                        <input
                            id="ci"
                            v-model="form.ci"
                            type="text"
                            :inputmode="esEmpresa ? 'numeric' : 'text'"
                            :class="formulario.campo"
                        />
                        <p v-if="form.errors.ci" :class="formulario.error">{{ form.errors.ci }}</p>
                    </div>

                    <div>
                        <label for="celular" :class="formulario.etiqueta">Celular <span class="text-red-600">*</span></label>
                        <input id="celular" v-model="form.celular" type="text" :class="formulario.campo" />
                        <p v-if="form.errors.celular" :class="formulario.error">{{ form.errors.celular }}</p>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="tipo_persona" :class="formulario.etiqueta">Tipo de persona <span class="text-red-600">*</span></label>
                        <select id="tipo_persona" v-model="form.tipo_persona_id" :class="formulario.campo">
                            <option value="" disabled>Selecciona una opción</option>
                            <option v-for="tipo in tiposVisibles" :key="tipo.id" :value="tipo.id">
                                {{ tipo.descripcion }}
                            </option>
                        </select>
                        <p v-if="form.errors.tipo_persona_id" :class="formulario.error">
                            {{ form.errors.tipo_persona_id }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- Cuenta de acceso -->
            <section :class="[formulario.tarjeta, 'xl:col-span-2']">
                <h2 :class="formulario.titulo">Cuenta de acceso</h2>
                <p :class="formulario.subtitulo">Correo, contraseña inicial y el rol que define el menú del usuario.</p>

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="email" :class="formulario.etiqueta">Correo electrónico <span class="text-red-600">*</span></label>
                        <input id="email" v-model="form.email" type="email" autocomplete="off" :class="formulario.campo" />
                        <p v-if="form.errors.email" :class="formulario.error">{{ form.errors.email }}</p>
                    </div>

                    <div>
                        <label for="rol" :class="formulario.etiqueta">Rol <span class="text-red-600">*</span></label>
                        <select id="rol" v-model="form.role_id" :class="formulario.campo">
                            <option value="" disabled>Selecciona un rol</option>
                            <option v-for="rol in rolesDisponibles" :key="rol.id" :value="rol.id">
                                {{ rol.descripcion }}
                            </option>
                        </select>
                        <p v-if="esAutoridad" :class="formulario.ayuda">Para autoridad, elige Decano o Director.</p>
                        <p v-if="form.errors.role_id" :class="formulario.error">{{ form.errors.role_id }}</p>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="password" :class="formulario.etiqueta">Contraseña inicial <span class="text-red-600">*</span></label>
                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            autocomplete="new-password"
                            :class="formulario.campo"
                        />
                        <p v-if="form.errors.password" :class="formulario.error">{{ form.errors.password }}</p>
                    </div>
                </div>
            </section>

            <!-- Acciones -->
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end xl:col-span-3">
                <Link href="/panel/usuarios" :class="formulario.botonSecundario">Cancelar</Link>
                <button type="submit" :disabled="form.processing" :class="formulario.botonPrimario">
                    {{ form.processing ? 'Guardando…' : 'Guardar usuario' }}
                </button>
            </div>
        </form>
    </PanelLayout>
</template>