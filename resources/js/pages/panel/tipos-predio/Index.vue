<script setup lang="ts">
import PanelLayout from '@/components/panel/PanelLayout.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{
    usuario: { name: string; rol: string };
    tipos: { id: number; descripcion: string }[];
}>();
</script>

<template>
    <PanelLayout titulo="Tipos de predio" :usuario="usuario">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <Link href="/panel/predios" class="text-sm font-semibold text-[var(--primario)] hover:underline">
                ← Volver a predios
            </Link>
            <Link
                href="/panel/tipos-predio/crear"
                class="rounded-lg bg-[var(--secundario)] px-4 py-2 text-sm font-semibold text-[var(--primario)]"
            >
                Nuevo tipo
            </Link>
        </div>

        <div class="overflow-x-auto rounded-xl ring-1 ring-borde">
            <table class="min-w-full divide-y divide-borde text-sm">
                <thead class="bg-[var(--primario)] text-left text-white">
                    <tr>
                        <th class="px-4 py-3">Tipo de predio</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-borde bg-superficie">
                    <tr v-for="tipo in tipos" :key="tipo.id">
                        <td class="px-4 py-3 font-medium">{{ tipo.descripcion }}</td>
                    </tr>
                    <tr v-if="tipos.length === 0">
                        <td class="px-4 py-8 text-center text-texto-suave">Aún no hay tipos de predio.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </PanelLayout>
</template>