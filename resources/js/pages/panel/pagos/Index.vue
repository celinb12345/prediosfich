<script setup lang="ts">
// Ruta en el proyecto: resources/js/pages/panel/pagos/Index.vue
// Reemplaza el archivo completo. Gestión de pagos con buscador y filtros.
import PanelLayout from '@/components/panel/PanelLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';

interface Fila {
    id: number;
    referencia: string;
    solicitante: string;
    rol: string | null;
    monto_total: string;
    situacion: string;
}

interface Enlace {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    usuario: { name: string; rol: string };
    filas: { data: Fila[]; links: Enlace[]; from: number | null; to: number | null; total: number };
    filtros: { buscar: string; situacion: string; rol: string };
    roles: string[];
}>();

const campo =
    'mt-1 w-full rounded-lg border border-borde px-3 py-2 text-sm focus:border-[var(--primario)] focus:outline-none';

const filtros = reactive({ ...props.filtros });

let temporizador: ReturnType<typeof setTimeout> | undefined;

watch(filtros, () => {
    clearTimeout(temporizador);
    temporizador = setTimeout(() => {
        router.get('/panel/pagos', { ...filtros }, { preserveState: true, preserveScroll: true, replace: true });
    }, 350);
});

function limpiar() {
    filtros.buscar = '';
    filtros.situacion = '';
    filtros.rol = '';
}

function clasesSituacion(texto: string): string {
    if (texto === 'Aprobado por el Decano') return 'bg-[var(--secundario)] text-[var(--primario)]';
    if (texto === 'Rechazado') return 'bg-red-100 text-red-700';
    if (texto === 'Sin comprobante') return 'bg-gray-200 text-texto-suave';
    if (texto.startsWith('Gratuito')) return 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200';
    return 'bg-amber-50 text-amber-800 ring-1 ring-amber-200';
}
</script>

<template>
    <PanelLayout titulo="Gestión de pagos" :usuario="usuario">
        <p class="mb-6 text-sm text-texto-suave">
            Pagos al contado con comprobante. Quedan pendientes hasta la aprobación del Decano.
        </p>

        <div class="mb-6 grid gap-4 rounded-xl bg-fondo p-4 sm:grid-cols-2 xl:grid-cols-4">
            <label class="block text-sm font-medium xl:col-span-2">
                Buscar
                <input v-model="filtros.buscar" type="search" placeholder="Referencia o nombre del solicitante" :class="campo" />
            </label>
            <label class="block text-sm font-medium">
                Situación
                <select v-model="filtros.situacion" :class="campo">
                    <option value="">Todas</option>
                    <option value="sin_comprobante">Sin comprobante</option>
                    <option value="por_aprobar">Por aprobar (Decano)</option>
                    <option value="aprobado">Aprobado</option>
                    <option value="rechazado">Rechazado</option>
                </select>
            </label>
            <label class="block text-sm font-medium">
                Rol del solicitante
                <select v-model="filtros.rol" :class="campo">
                    <option value="">Todos</option>
                    <option v-for="r in roles" :key="r" :value="r">{{ r }}</option>
                </select>
            </label>
            <div class="sm:col-span-2 xl:col-span-4">
                <button type="button" class="text-sm font-semibold text-[var(--primario)] hover:underline" @click="limpiar">
                    Limpiar filtros
                </button>
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl ring-1 ring-borde">
            <table class="min-w-full divide-y divide-borde text-sm">
                <thead class="bg-[var(--primario)] text-left text-xs font-semibold uppercase tracking-wide text-white">
                    <tr>
                        <th class="px-4 py-3">Solicitud</th>
                        <th class="px-4 py-3">Solicitante</th>
                        <th class="px-4 py-3">Rol</th>
                        <th class="px-4 py-3">Monto (Bs.)</th>
                        <th class="px-4 py-3">Situación</th>
                        <th class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-borde bg-superficie text-texto">
                    <tr v-for="fila in filas.data" :key="fila.id">
                        <td class="px-4 py-3 font-medium">{{ fila.referencia }}</td>
                        <td class="px-4 py-3">{{ fila.solicitante }}</td>
                        <td class="px-4 py-3 text-texto-suave">{{ fila.rol ?? '—' }}</td>
                        <td class="px-4 py-3">{{ fila.monto_total }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="clasesSituacion(fila.situacion)">
                                {{ fila.situacion }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <Link :href="`/panel/pagos/${fila.id}`" class="font-semibold text-[var(--primario)] hover:underline">Ver</Link>
                        </td>
                    </tr>
                    <tr v-if="filas.data.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-texto-suave">No hay resultados con esos filtros.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav class="mt-6 flex flex-wrap items-center justify-between gap-2 text-sm">
            <p class="text-texto-suave">Mostrando {{ filas.from ?? 0 }} a {{ filas.to ?? 0 }} de {{ filas.total }}</p>
            <div class="flex flex-wrap gap-1">
                <template v-for="enlace in filas.links" :key="enlace.label">
                    <Link
                        v-if="enlace.url"
                        :href="enlace.url"
                        preserve-state
                        class="rounded-md px-3 py-1.5"
                        :class="enlace.active ? 'bg-[var(--primario)] text-white' : 'bg-superficie text-texto-suave ring-1 ring-borde hover:bg-fondo'"
                    >
                        <span>{{ enlace.label.replaceAll("&laquo;", "«").replaceAll("&raquo;", "»") }}</span>
                    </Link>
                    <span v-else class="rounded-md px-3 py-1.5 text-texto-suave"><span>{{ enlace.label.replaceAll("&laquo;", "«").replaceAll("&raquo;", "»") }}</span></span>
                </template>
            </div>
        </nav>
    </PanelLayout>
</template>
