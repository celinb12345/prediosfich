<script setup lang="ts">
// Ruta en el proyecto: resources/js/pages/panel/solicitantes/Index.vue
import CalendarioSolicitudes from '@/components/panel/CalendarioSolicitudes.vue';
import PanelLayout from '@/components/panel/PanelLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

interface FilaSolicitud {
    id: number;
    referencia: string;
    evento: string;
    solicitante: string;
    estado: string;
    fecha: string;
}

interface Enlace {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    usuario: { name: string; rol: string };
    solicitudes: {
        data: FilaSolicitud[];
        links: Enlace[];
        from: number | null;
        to: number | null;
        total: number;
    };
    filtros: { estado: string };
    puedeSolicitar: boolean;
    puedeVerCalendario: boolean;
}>();

const etiquetasEstado: Record<string, string> = {
    pendiente: 'Pendiente',
    pagada: 'Pagada',
    aprobada: 'Aprobada',
    rechazada: 'Rechazada',
    cancelada: 'Cancelada',
};

const clasesEstado: Record<string, string> = {
    pendiente: 'bg-fondo text-texto-suave ring-1 ring-borde',
    pagada: 'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
    aprobada: 'bg-[var(--secundario)] text-[var(--primario)]',
    rechazada: 'bg-red-50 text-red-700 ring-1 ring-red-200',
    cancelada: 'bg-fondo text-texto-suave ring-1 ring-borde',
};

const opcionesFiltro = [
    { valor: 'todas', texto: 'Todas' },
    { valor: 'pendiente', texto: 'Pendientes' },
    { valor: 'pagada', texto: 'Pagadas (esperan aprobación)' },
    { valor: 'aprobada', texto: 'Aprobadas' },
    { valor: 'rechazada', texto: 'Rechazadas' },
];

const estado = ref(props.filtros.estado);

function cambiarFiltro() {
    router.get(
        '/panel/solicitantes',
        estado.value === 'todas' ? {} : { estado: estado.value },
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <PanelLayout titulo="Solicitudes de préstamo" :usuario="usuario">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <p class="text-sm text-texto-suave">Revisa el estado de tus solicitudes de préstamo.</p>
                <label class="flex items-center gap-2 text-sm font-medium">
                    Estado
                    <select v-model="estado" class="rounded-lg border border-borde px-3 py-1.5 text-sm" @change="cambiarFiltro">
                        <option v-for="o in opcionesFiltro" :key="o.valor" :value="o.valor">{{ o.texto }}</option>
                    </select>
                </label>
            </div>

            <div class="flex flex-wrap gap-2">
                <CalendarioSolicitudes v-if="puedeVerCalendario" />

                <Link
                    v-if="puedeSolicitar"
                    href="/panel/solicitantes/crear"
                    class="rounded-lg bg-[var(--secundario)] px-4 py-2 text-sm font-semibold text-[var(--primario)]"
                >
                    Nueva solicitud
                </Link>
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl ring-1 ring-borde">
            <table class="min-w-full divide-y divide-borde text-sm">
                <thead class="bg-[var(--primario)] text-left text-xs font-semibold uppercase tracking-wide text-white">
                    <tr>
                        <th class="px-4 py-3">Referencia</th>
                        <th class="px-4 py-3">Evento</th>
                        <th class="px-4 py-3">Solicitante</th>
                        <th class="px-4 py-3">Fecha</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-borde bg-superficie text-texto">
                    <tr v-for="fila in solicitudes.data" :key="fila.id">
                        <td class="px-4 py-3 font-medium">{{ fila.referencia }}</td>
                        <td class="px-4 py-3">{{ fila.evento }}</td>
                        <td class="px-4 py-3">{{ fila.solicitante }}</td>
                        <td class="px-4 py-3 text-texto-suave">{{ fila.fecha }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="clasesEstado[fila.estado]">
                                {{ etiquetasEstado[fila.estado] ?? fila.estado }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <Link :href="`/panel/solicitantes/${fila.id}`" class="font-semibold text-[var(--primario)] hover:underline">
                                Ver
                            </Link>
                        </td>
                    </tr>
                    <tr v-if="solicitudes.data.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-texto-suave">No hay solicitudes con este filtro.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav class="mt-6 flex flex-wrap items-center justify-between gap-2 text-sm">
            <p class="text-texto-suave">
                Mostrando {{ solicitudes.from ?? 0 }} a {{ solicitudes.to ?? 0 }} de {{ solicitudes.total }}
            </p>
            <div class="flex flex-wrap gap-1">
                <template v-for="enlace in solicitudes.links" :key="enlace.label">
                    <Link
                        v-if="enlace.url"
                        :href="enlace.url"
                        preserve-state
                        class="rounded-md px-3 py-1.5"
                        :class="enlace.active ? 'bg-[var(--primario)] text-white' : 'bg-superficie text-texto-suave ring-1 ring-borde hover:bg-fondo'"
                    >
                        <span>{{ enlace.label.replaceAll("&laquo;", "«").replaceAll("&raquo;", "»") }}</span>
                    </Link>
                    <span v-else class="rounded-md px-3 py-1.5 text-texto-suave">
                        <span>{{ enlace.label.replaceAll("&laquo;", "«").replaceAll("&raquo;", "»") }}</span>
                    </span>
                </template>
            </div>
        </nav>
    </PanelLayout>
</template>
