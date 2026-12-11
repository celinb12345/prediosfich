<script setup lang="ts">
import PanelLayout from '@/components/panel/PanelLayout.vue';
import { formulario } from '@/lib/estilos';
import { Link, useForm } from '@inertiajs/vue3';

defineProps<{ usuario: { name: string; rol: string } }>();

const form = useForm({ descripcion: '' });

function guardar() {
    form.post('/panel/tipos-predio');
}
</script>

<template>
    <PanelLayout titulo="Nuevo tipo de predio" :usuario="usuario">
        <div class="mb-6">
            <Link href="/panel/tipos-predio" class="text-sm font-medium text-texto-suave hover:text-[var(--primario)]">
                ← Volver a tipos de predio
            </Link>
        </div>

        <form :class="[formulario.tarjeta, 'grid max-w-3xl gap-5']" @submit.prevent="guardar">
            <div>
                <h2 :class="formulario.titulo">Datos del tipo</h2>
                <p :class="formulario.subtitulo">Por ejemplo: Coliseo, Aula, Cancha sintética.</p>
            </div>

            <div>
                <label for="descripcion" :class="formulario.etiqueta">Nombre del tipo</label>
                <input id="descripcion" v-model="form.descripcion" type="text" :class="formulario.campo" />
                <p v-if="form.errors.descripcion" :class="formulario.error">{{ form.errors.descripcion }}</p>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-borde pt-6 sm:flex-row sm:justify-end">
                <Link href="/panel/tipos-predio" :class="formulario.botonSecundario">Cancelar</Link>
                <button type="submit" :disabled="form.processing" :class="formulario.botonPrimario">
                    {{ form.processing ? 'Guardando…' : 'Guardar tipo' }}
                </button>
            </div>
        </form>
    </PanelLayout>
</template>