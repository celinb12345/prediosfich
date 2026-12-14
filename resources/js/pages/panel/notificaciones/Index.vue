<script setup lang="ts">
// Ruta en el proyecto: resources/js/pages/panel/notificaciones/Index.vue (nuevo)
import PanelLayout from '@/components/panel/PanelLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';

interface Item {
    id: number;
    tipo: string;
    tipo_texto: string;
    titulo: string;
    mensaje: string;
    url: string | null;
    leida: boolean;
    hace: string;
    fecha: string;
}

interface Enlace {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    usuario: { name: string; rol: string };
    notificaciones: { data: Item[]; links: Enlace[]; from: number | null; to: number | null; total: number };
    filtros: { estado: string; tipo: string; desde: string; hasta: string; buscar: string };
    tipos: Record<string, string>;
}>();

const campo =
    'mt-1 w-full rounded-lg border border-borde px-3 py-2 text-sm focus:border-[var(--primario)] focus:outline-none';

const filtros = reactive({ ...props.filtros });
let temporizador: ReturnType<typeof setTimeout> | undefined;

watch(filtros, () => {
    clearTimeout(temporizador);
    temporizador = setTimeout(() => {
        router.get('/panel/notificaciones', { ...filtros }, { preserveState: true, preserveScroll: true, replace: true });
    }, 350);
});

function limpiar() {
    Object.assign(filtros, { estado: '', tipo: '', desde: '', hasta: '', buscar: '' });
}

function abrir(n: Item) {
    router.post(`/panel/notificaciones/${n.id}/abrir`);
}

function borrar(n: Item) {
    router.delete(`/panel/notificaciones/${n.id}`, { preserveScroll: true });
}

function limpiarLeidas() {
    if (window.confirm('¿Borrar todas las notificaciones que ya leíste?')) {
        router.delete('/panel/notificaciones/leidas', { preserveScroll: true });
    }
}

function leerTodas() {
    router.post('/panel/notificaciones/leer-todas', {}, { preserveScroll: true });
}

const iconos: Record<string, string> = {
    entrega: '🔑',
    recepcion: '📥',
    solicitud: '📝',
    pago: '💵',
    aprobacion: '✅',
    rechazo: '❌',
};
</script>

<template>
    <PanelLayout titulo="Notificaciones" :usuario="usuario">
        <div class="mb-6 grid gap-4 rounded-xl bg-fondo p-4 sm:grid-cols-2 xl:grid-cols-5">
            <label class="block text-sm font-medium xl:col-span-2">
                Buscar
                <input v-model="filtros.buscar" type="search" placeholder="Solicitud, predio o persona" :class="campo" />
            </label>
            <label class="block text-sm font-medium">
                Estado
                <select v-model="filtros.estado" :class="campo">
                    <option value="">Todas</option>
                    <option value="no_leidas">No leídas</option>
                    <option value="leidas">Leídas</option>
                </select>
            </label>
            <label class="block text-sm font-medium">
                Tipo
                <select v-model="filtros.tipo" :class="campo">
                    <option value="">Todos</option>
                    <option v-for="(texto, clave) in tipos" :key="clave" :value="clave">{{ texto }}</option>
                </select>
            </label>
            <div class="grid grid-cols-2 gap-2">
                <label class="block text-sm font-medium">
                    Desde
                    <input v-model="filtros.desde" type="date" :class="campo" />
                </label>
                <label class="block text-sm font-medium">
                    Hasta
                    <input v-model="filtros.hasta" type="date" :class="campo" />
                </label>
            </div>
            <div class="flex flex-wrap gap-4 sm:col-span-2 xl:col-span-5">
                <button type="button" class="text-sm font-semibold text-[var(--primario)] hover:underline" @click="limpiar">Limpiar filtros</button>
                <button type="button" class="text-sm font-semibold text-[var(--primario)] hover:underline" @click="leerTodas">Marcar todas como leídas</button>
                <button type="button" class="text-sm font-semibold text-red-600 hover:underline" @click="limpiarLeidas">Borrar las leídas</button>
            </div>
        </div>

        <ul class="divide-y divide-borde overflow-hidden rounded-xl ring-1 ring-borde">
            <li v-for="n in notificaciones.data" :key="n.id" class="relative">
                <button
                    type="button"
                    class="flex w-full gap-4 px-5 py-4 text-left hover:bg-fondo"
                    :class="n.leida ? 'bg-superficie' : 'bg-blue-50/60'"
                    @click="abrir(n)"
                >
                    <span class="text-xl leading-6">{{ iconos[n.tipo] ?? '🔔' }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="flex flex-wrap items-center gap-2">
                            <span class="text-sm" :class="n.leida ? '' : 'font-semibold'">{{ n.titulo }}</span>
                            <span class="rounded-full bg-fondo px-2 py-0.5 text-xs text-texto-suave ring-1 ring-borde">{{ n.tipo_texto }}</span>
                        </span>
                        <span class="mt-1 block text-sm text-texto-suave">{{ n.mensaje }}</span>
                        <span class="mt-1 block text-xs text-texto-suave">{{ n.fecha }} · {{ n.hace }}</span>
                    </span>
                    <span v-if="!n.leida" class="mt-2 h-2.5 w-2.5 shrink-0 rounded-full bg-[var(--primario)]" />
                </button>
                <button
                    type="button"
                    class="absolute right-3 top-3 rounded px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50"
                    @click.stop="borrar(n)"
                >
                    Borrar
                </button>
            </li>
            <li v-if="notificaciones.data.length === 0" class="px-5 py-10 text-center text-sm text-texto-suave">
                No hay notificaciones con esos filtros.
            </li>
        </ul>

        <nav class="mt-6 flex flex-wrap items-center justify-between gap-2 text-sm">
            <p class="text-texto-suave">Mostrando {{ notificaciones.from ?? 0 }} a {{ notificaciones.to ?? 0 }} de {{ notificaciones.total }}</p>
            <div class="flex flex-wrap gap-1">
                <template v-for="enlace in notificaciones.links" :key="enlace.label">
                    <Link
                        v-if="enlace.url"
                        :href="enlace.url"
                        preserve-state
                        class="rounded-md px-3 py-1.5"
                        :class="enlace.active ? 'bg-[var(--primario)] text-white' : 'bg-superficie text-texto-suave ring-1 ring-borde hover:bg-fondo'"
                    >
                        <span v-html="enlace.label" />
                    </Link>
                    <span v-else class="rounded-md px-3 py-1.5 text-texto-suave"><span v-html="enlace.label" /></span>
                </template>
            </div>
        </nav>
    </PanelLayout>
</template>
