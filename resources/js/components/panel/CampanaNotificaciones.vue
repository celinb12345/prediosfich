<script setup lang="ts">
// Ruta en el proyecto: resources/js/components/panel/CampanaNotificaciones.vue (nuevo)
// Campana con contador de no leídas. Se refresca cada 60 s solo si la pestaña está visible.
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

interface Item {
    id: number;
    tipo: string;
    titulo: string;
    mensaje: string;
    url: string | null;
    leida: boolean;
    hace: string;
}

const pagina = usePage<{ avisos?: { notificaciones_no_leidas?: number } }>();
const noLeidas = ref<number>(pagina.props.avisos?.notificaciones_no_leidas ?? 0);
const ultimas = ref<Item[]>([]);
const abierta = ref(false);
const cargando = ref(false);
const raiz = ref<HTMLElement | null>(null);

watch(
    () => pagina.props.avisos?.notificaciones_no_leidas,
    (valor) => {
        if (typeof valor === 'number') noLeidas.value = valor;
    },
);

const iconos: Record<string, string> = {
    entrega: '🔑',
    recepcion: '📥',
    solicitud: '📝',
    pago: '💵',
    aprobacion: '✅',
    rechazo: '❌',
};

const etiqueta = computed(() => (noLeidas.value > 99 ? '99+' : String(noLeidas.value)));

async function cargar(): Promise<void> {
    cargando.value = true;
    try {
        const r = await fetch('/panel/notificaciones/resumen', { headers: { Accept: 'application/json' } });
        if (r.ok) {
            const datos: { no_leidas: number; ultimas: Item[] } = await r.json();
            noLeidas.value = datos.no_leidas;
            ultimas.value = datos.ultimas;
        }
    } catch {
        // Sin conexión: se intenta en el siguiente ciclo.
    } finally {
        cargando.value = false;
    }
}

function alternar() {
    abierta.value = !abierta.value;
    if (abierta.value) cargar();
}

function abrir(item: Item) {
    abierta.value = false;
    router.post(`/panel/notificaciones/${item.id}/abrir`);
}

function leerTodas() {
    router.post('/panel/notificaciones/leer-todas', {}, { preserveScroll: true, onSuccess: () => cargar() });
}

function borrar(item: Item) {
    router.delete(`/panel/notificaciones/${item.id}`, { preserveScroll: true, onSuccess: () => cargar() });
}

function limpiarLeidas() {
    router.delete('/panel/notificaciones/leidas', { preserveScroll: true, onSuccess: () => cargar() });
}

function alHacerClicFuera(e: MouseEvent) {
    if (abierta.value && raiz.value && !raiz.value.contains(e.target as Node)) abierta.value = false;
}

let intervalo: ReturnType<typeof setInterval> | undefined;

onMounted(() => {
    document.addEventListener('click', alHacerClicFuera);
    intervalo = setInterval(() => {
        if (document.visibilityState === 'visible') cargar();
    }, 60000);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', alHacerClicFuera);
    clearInterval(intervalo);
});
</script>

<template>
    <div ref="raiz" class="relative">
        <button
            type="button"
            class="relative flex h-10 w-10 items-center justify-center rounded-lg ring-1 ring-borde hover:bg-fondo"
            aria-label="Notificaciones"
            @click="alternar"
        >
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5 text-[var(--primario)]">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 1 1-6 0" />
            </svg>
            <span
                v-if="noLeidas > 0"
                class="absolute -right-1.5 -top-1.5 min-w-[1.25rem] rounded-full bg-red-600 px-1 text-center text-xs font-bold leading-5 text-white"
            >
                {{ etiqueta }}
            </span>
        </button>

        <div
            v-if="abierta"
            class="absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-xl bg-superficie shadow-xl ring-1 ring-borde sm:w-96"
        >
            <div class="flex items-center justify-between border-b border-borde px-4 py-3">
                <p class="font-semibold text-[var(--primario)]">Notificaciones</p>
                <div class="flex gap-3">
                    <button v-if="noLeidas > 0" type="button" class="text-xs font-semibold text-[var(--primario)] hover:underline" @click="leerTodas">
                        Marcar leídas
                    </button>
                    <button v-if="ultimas.some((n) => n.leida)" type="button" class="text-xs font-semibold text-red-600 hover:underline" @click="limpiarLeidas">
                        Limpiar leídas
                    </button>
                </div>
            </div>

            <ul class="max-h-96 divide-y divide-borde overflow-y-auto">
                <li v-for="n in ultimas" :key="n.id" class="group relative">
                    <button
                        type="button"
                        class="flex w-full gap-3 px-4 py-3 text-left hover:bg-fondo"
                        :class="n.leida ? '' : 'bg-blue-50/60'"
                        @click="abrir(n)"
                    >
                        <span class="text-lg leading-6">{{ iconos[n.tipo] ?? '🔔' }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm" :class="n.leida ? 'text-texto' : 'font-semibold text-texto'">{{ n.titulo }}</span>
                            <span class="block truncate text-xs text-texto-suave">{{ n.mensaje }}</span>
                            <span class="mt-0.5 block text-xs" :class="n.leida ? 'text-texto-suave' : 'font-semibold text-[var(--primario)]'">{{ n.hace }}</span>
                        </span>
                        <span v-if="!n.leida" class="mt-2 h-2.5 w-2.5 shrink-0 rounded-full bg-[var(--primario)]" />
                    </button>
                    <button
                        type="button"
                        class="absolute right-2 top-2 rounded p-1 text-xs text-texto-suave opacity-60 hover:bg-red-50 hover:text-red-600 hover:opacity-100"
                        aria-label="Borrar notificación"
                        title="Borrar"
                        @click.stop="borrar(n)"
                    >
                        ✕
                    </button>
                </li>
                <li v-if="!cargando && ultimas.length === 0" class="px-4 py-8 text-center text-sm text-texto-suave">No tienes notificaciones.</li>
                <li v-if="cargando && ultimas.length === 0" class="px-4 py-8 text-center text-sm text-texto-suave">Cargando…</li>
            </ul>

            <Link href="/panel/notificaciones" class="block border-t border-borde px-4 py-3 text-center text-sm font-semibold text-[var(--primario)] hover:bg-fondo">
                Ver todas
            </Link>
        </div>
    </div>
</template>
