<script setup lang="ts">
// Ruta en el proyecto: resources/js/pages/panel/notificaciones/Index.vue (nuevo)
import PanelLayout from '@/components/panel/PanelLayout.vue';
import IconoNotificacion from '@/components/panel/IconoNotificacion.vue';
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
            <li v-for="n in notificaciones.data" :key="n.id" class="group relative">
                <button
                    type="button"
                    class="flex w-full items-start gap-4 py-4 pl-5 pr-28 text-left transition hover:bg-fondo"
                    :class="n.leida ? 'bg-superficie' : 'border-l-4 border-[var(--primario)] bg-blue-50/60 pl-4'"
                    @click="abrir(n)"
                >
                    <IconoNotificacion :tipo="n.tipo" :no-leida="!n.leida" />
                    <span class="min-w-0 flex-1">
                        <span class="flex flex-wrap items-center gap-2">
                            <span class="text-sm" :class="n.leida ? '' : 'font-semibold'">{{ n.titulo }}</span>
                            <span class="rounded-full bg-fondo px-2 py-0.5 text-xs text-texto-suave ring-1 ring-borde">{{ n.tipo_texto }}</span>
                        </span>
                        <span class="mt-1 block text-sm text-texto-suave">{{ n.mensaje }}</span>
                        <span class="mt-1 block text-xs text-texto-suave">{{ n.fecha }} · {{ n.hace }}</span>
                    </span>
                </button>
                <button
                    type="button"
                    class="absolute right-4 top-4 inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-texto-suave ring-1 ring-borde transition hover:bg-red-50 hover:text-red-600 hover:ring-red-200"
                    title="Borrar notificación"
                    @click.stop="borrar(n)"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.35 9m-4.78 0L9.26 9m9.97-3.21c.34.05.68.1 1.02.16m-1.02-.16L18.16 19.67A2.25 2.25 0 0 1 15.92 21.75H8.08a2.25 2.25 0 0 1-2.24-2.08L4.77 5.79m14.46 0a48.1 48.1 0 0 0-3.48-.4m-12 .56c.34-.06.68-.11 1.02-.16m0 0a48.1 48.1 0 0 1 3.48-.4m7.5 0v-.92c0-1.18-.91-2.16-2.09-2.2a51.96 51.96 0 0 0-3.32 0c-1.18.04-2.09 1.02-2.09 2.2v.92m7.5 0a48.67 48.67 0 0 0-7.5 0" /></svg>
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
                        <span>{{ enlace.label.replaceAll("&laquo;", "«").replaceAll("&raquo;", "»") }}</span>
                    </Link>
                    <span v-else class="rounded-md px-3 py-1.5 text-texto-suave"><span>{{ enlace.label.replaceAll("&laquo;", "«").replaceAll("&raquo;", "»") }}</span></span>
                </template>
            </div>
        </nav>
    </PanelLayout>
</template>
