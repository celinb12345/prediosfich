<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

// Ruta en el proyecto: resources/js/components/panel/AvisoPendientes.vue
const page = usePage();

const pendientes = computed<number>(() => {
    const avisos = page.props.avisos as { solicitudes_pendientes?: number } | undefined;

    return avisos?.solicitudes_pendientes ?? 0;
});
</script>

<template>
    <Link
        v-if="pendientes > 0"
        href="/panel/solicitantes?estado=pendiente"
        class="fixed bottom-4 right-4 z-40 flex max-w-xs items-center gap-3 rounded-xl bg-[var(--secundario)] px-4 py-3 text-sm font-semibold text-[var(--primario)] shadow-lg ring-1 ring-borde"
    >
        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[var(--primario)] text-xs text-white">
            {{ pendientes }}
        </span>
        <span>Tienes solicitudes pendientes. Revísalas en Mis solicitudes.</span>
    </Link>
</template>
