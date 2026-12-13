<script setup lang="ts">
// Ruta en el proyecto: resources/js/pages/panel/pagos/Index.vue
// Reemplaza el archivo completo. Sin deudores ni cuotas.
import PanelLayout from '@/components/panel/PanelLayout.vue';
import { Link } from '@inertiajs/vue3';

interface Fila {
    id: number;
    referencia: string;
    solicitante: string;
    monto_total: string;
    situacion: string;
}

defineProps<{
    usuario: { name: string; rol: string };
    filas: Fila[];
}>();

function clasesSituacion(texto: string): string {
    if (texto === 'Aprobado por el Decano') {
        return 'bg-[var(--secundario)] text-[var(--primario)]';
    }

    if (texto === 'Cancelado') {
        return 'bg-red-100 text-red-700';
    }

    if (texto === 'Sin comprobante') {
        return 'bg-gray-200 text-texto-suave';
    }

    return 'bg-amber-50 text-amber-800 ring-1 ring-amber-200';
}
</script>

<template>
    <PanelLayout titulo="Gestión de pagos" :usuario="usuario">
        <p class="mb-6 text-sm text-texto-suave">
            Solicitudes con préstamo cobrado. El pago se registra con la foto del comprobante y queda pendiente hasta la aprobación del Decano.
        </p>

        <div class="overflow-x-auto rounded-xl ring-1 ring-borde">
            <table class="min-w-full divide-y divide-borde text-sm">
                <thead class="bg-[var(--primario)] text-left text-xs font-semibold uppercase tracking-wide text-white">
                    <tr>
                        <th class="px-4 py-3">Solicitud</th>
                        <th class="px-4 py-3">Solicitante</th>
                        <th class="px-4 py-3">Monto (Bs.)</th>
                        <th class="px-4 py-3">Situación</th>
                        <th class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-borde bg-superficie text-texto">
                    <tr v-for="fila in filas" :key="fila.id">
                        <td class="px-4 py-3 font-medium">{{ fila.referencia }}</td>
                        <td class="px-4 py-3">{{ fila.solicitante }}</td>
                        <td class="px-4 py-3">{{ fila.monto_total }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="clasesSituacion(fila.situacion)">
                                {{ fila.situacion }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <Link :href="`/panel/pagos/${fila.id}`" class="font-semibold text-[var(--primario)] hover:underline">
                                Ver
                            </Link>
                        </td>
                    </tr>
                    <tr v-if="filas.length === 0">
                        <td colspan="5" class="px-4 py-8 text-center text-texto-suave">No hay solicitudes con cobro.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </PanelLayout>
</template>
