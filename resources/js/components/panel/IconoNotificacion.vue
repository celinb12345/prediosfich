<script setup lang="ts">
// Ruta en el proyecto: resources/js/components/panel/IconoNotificacion.vue (nuevo)
// Ícono profesional por tipo de notificación: círculo de color + ícono de línea (SVG).
import { computed } from 'vue';

const props = withDefaults(defineProps<{ tipo: string; noLeida?: boolean; tamano?: 'sm' | 'md' }>(), {
    noLeida: false,
    tamano: 'md',
});

const estilos: Record<string, { color: string; trazos: string[] }> = {
    entrega: {
        color: 'bg-amber-100 text-amber-700 ring-amber-200',
        trazos: ['M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.03 5.91c-.57-.1-1.17.03-1.58.44L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.82c0-.6.24-1.17.66-1.59l6.4-6.4c.41-.41.54-1.01.44-1.58A6 6 0 1 1 21.75 8.25Z'],
    },
    recepcion: {
        color: 'bg-teal-100 text-teal-700 ring-teal-200',
        trazos: ['M9 3.75H6.91a2.25 2.25 0 0 0-2.15 1.6L2.36 13.1a2.25 2.25 0 0 0-.1.66V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.24c0-.22-.03-.44-.1-.66l-2.4-7.75a2.25 2.25 0 0 0-2.15-1.6H15M2.25 13.5h3.86a2.25 2.25 0 0 1 2.01 1.24l.27.53a2.25 2.25 0 0 0 2.01 1.24h3.2a2.25 2.25 0 0 0 2.01-1.24l.27-.53a2.25 2.25 0 0 1 2.01-1.24h3.86M12 3v8.25m0 0-3-3m3 3 3-3'],
    },
    solicitud: {
        color: 'bg-blue-100 text-blue-700 ring-blue-200',
        trazos: ['M19.5 14.25v-2.63a3.38 3.38 0 0 0-3.38-3.37h-1.5A1.13 1.13 0 0 1 13.5 7.13v-1.5a3.38 3.38 0 0 0-3.38-3.38H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.63c-.62 0-1.13.5-1.13 1.13v17.25c0 .62.5 1.12 1.13 1.12h12.75c.62 0 1.12-.5 1.12-1.12V11.25a9 9 0 0 0-9-9Z'],
    },
    pago: {
        color: 'bg-indigo-100 text-indigo-700 ring-indigo-200',
        trazos: ['M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z'],
    },
    aprobacion: {
        color: 'bg-emerald-100 text-emerald-700 ring-emerald-200',
        trazos: ['M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
    },
    rechazo: {
        color: 'bg-red-100 text-red-700 ring-red-200',
        trazos: ['m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
    },
};

const porDefecto = {
    color: 'bg-slate-100 text-slate-700 ring-slate-200',
    trazos: ['M14.86 17.08a23.85 23.85 0 0 0 5.45-1.31A8.97 8.97 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.97 8.97 0 0 1-2.31 6.02c1.73.64 3.56 1.09 5.45 1.31m5.72 0a24.26 24.26 0 0 1-5.72 0m5.72 0a3 3 0 1 1-5.72 0'],
};

const estilo = computed(() => estilos[props.tipo] ?? porDefecto);
const caja = computed(() => (props.tamano === 'sm' ? 'h-9 w-9' : 'h-11 w-11'));
const icono = computed(() => (props.tamano === 'sm' ? 'h-[18px] w-[18px]' : 'h-5 w-5'));
</script>

<template>
    <span class="relative inline-flex shrink-0">
        <span class="flex items-center justify-center rounded-full ring-1" :class="[caja, estilo.color]">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" :class="icono" aria-hidden="true">
                <path v-for="(d, i) in estilo.trazos" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
            </svg>
        </span>
        <span v-if="noLeida" class="absolute -right-0.5 -top-0.5 h-3 w-3 rounded-full bg-[var(--primario)] ring-2 ring-white" />
    </span>
</template>
