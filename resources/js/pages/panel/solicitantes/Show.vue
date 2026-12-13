<script setup lang="ts">
// Ruta en el proyecto: resources/js/pages/panel/solicitantes/Show.vue
import ComprobanteModal from '@/components/panel/ComprobanteModal.vue';
import PanelLayout from '@/components/panel/PanelLayout.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{
    usuario: { name: string; rol: string };
    solicitud: {
        id: number;
        referencia: string;
        estado: string;
        proveido: string | null;
        evento: string;
        solicitante: string;
        fecha: string;
    };
    predios: { nombre: string; fecha: string; hora_inicio: string; hora_fin: string; activo: boolean }[];
    respaldos: { id: number; tipo: string; url: string }[];
    puedeSubirRespaldo: boolean;
    puedePagar: boolean;
    puedeDecidir: boolean;
    puedeRechazar: boolean;
    comprobante: { monto: string; tipo_prestamo: string; url: string } | null;
    whatsapp: { numero: string | null; enlace: string; enviado_at: string | null } | null;
    reserva: { estado: string; tipo_prestamo: string; monto_total: string } | null;
}>();

const campo =
    'mt-1 w-full rounded-lg border border-borde px-3 py-2 text-sm focus:border-[var(--primario)] focus:outline-none';

const etiquetasEstado: Record<string, string> = {
    pendiente: 'Pendiente de pago',
    pagada: 'Pagada, esperando aprobación',
    aprobada: 'Aprobada',
    rechazada: 'Rechazada',
    cancelada: 'Cancelada',
};

const etiquetasTipoPrestamo: Record<string, string> = {
    gratuito: 'Gratuito',
    cobrado: 'Cobrado',
};

// Pago: sube el comprobante y pasa la solicitud a pagada
const formPago = useForm({
    tipo_prestamo: 'cobrado',
    comprobante: null as File | null,
});

function alElegirComprobante(evento: Event) {
    formPago.comprobante = (evento.target as HTMLInputElement).files?.[0] ?? null;
}

function pagar() {
    formPago.post(`/panel/solicitantes/${props.solicitud.id}/pagar`, {
        forceFormData: true,
        preserveScroll: true,
    });
}

// Decisión del Decano: aprueba directamente, comentario opcional
const formAprobar = useForm({
    comentario: '',
});

function aprobar() {
    formAprobar.post(`/panel/solicitantes/${props.solicitud.id}/aprobar`, {
        preserveScroll: true,
    });
}

function rechazar() {
    if (!window.confirm('¿Seguro que deseas rechazar esta solicitud? Sus fechas quedarán libres.')) {
        return;
    }

    router.post(`/panel/solicitantes/${props.solicitud.id}/rechazar`, {}, { preserveScroll: true });
}

// Comprobante en ventana difuminada
const mostrarComprobante = ref(false);

// WhatsApp: abre el chat con el mensaje y el enlace, y registra el envío
const mensajeWhatsapp = computed(() => {
    if (!props.whatsapp) {
        return '';
    }

    return (
        `Hola, su solicitud ${props.solicitud.referencia} fue aprobada. ` +
        `Aquí está su comprobante de pago: ${props.whatsapp.enlace}`
    );
});

const enlaceWhatsapp = computed(() => {
    if (!props.whatsapp?.numero) {
        return null;
    }

    const solo = props.whatsapp.numero.replace(/\D/g, '');
    const numero = solo.length === 8 ? `591${solo}` : solo;

    return `https://wa.me/${numero}?text=${encodeURIComponent(mensajeWhatsapp.value)}`;
});

function enviarWhatsapp() {
    if (!enlaceWhatsapp.value) {
        return;
    }

    window.open(enlaceWhatsapp.value, '_blank', 'noopener');

    router.post(`/panel/solicitantes/${props.solicitud.id}/whatsapp`, {}, { preserveScroll: true });
}

// Respaldos
const formRespaldo = useForm({
    tipo: 'carta',
    archivo: null as File | null,
});

function alElegirArchivo(evento: Event) {
    formRespaldo.archivo = (evento.target as HTMLInputElement).files?.[0] ?? null;
}

function subirRespaldo() {
    formRespaldo.post(`/panel/solicitantes/${props.solicitud.id}/respaldos`, {
        forceFormData: true,
        onSuccess: () => formRespaldo.reset(),
    });
}

const etiquetasTipo: Record<string, string> = {
    carta: 'Carta al Decano',
    proveido: 'Proveído',
    titulo: 'Título',
    acta: 'Acta',
    otro: 'Otro',
};
</script>

<template>
    <PanelLayout :titulo="`Solicitud ${solicitud.referencia}`" :usuario="usuario">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <Link href="/panel/solicitantes" class="text-sm font-semibold text-[var(--primario)] hover:underline">
                ← Volver a solicitudes
            </Link>
            <span class="rounded-full bg-[var(--secundario)] px-3 py-1 text-sm font-semibold text-[var(--primario)]">
                {{ etiquetasEstado[solicitud.estado] ?? solicitud.estado }}
            </span>
        </div>

        <section class="mb-10 grid gap-3 rounded-xl bg-fondo p-5 text-sm sm:grid-cols-2 xl:grid-cols-3">
            <p><span class="font-semibold">Solicitante:</span> {{ solicitud.solicitante }}</p>
            <p><span class="font-semibold">Evento:</span> {{ solicitud.evento }}</p>
            <p><span class="font-semibold">Registrada:</span> {{ solicitud.fecha }}</p>
        </section>

        <!-- Predios -->
        <section class="mb-10">
            <h2 class="mb-4 text-lg font-semibold text-[var(--primario)]">Predios solicitados</h2>
            <div class="overflow-x-auto rounded-xl ring-1 ring-borde">
                <table class="min-w-full divide-y divide-borde text-sm">
                    <thead class="bg-[var(--primario)] text-left text-white">
                        <tr>
                            <th class="px-4 py-3">Predio</th>
                            <th class="px-4 py-3">Fecha</th>
                            <th class="px-4 py-3">Horario</th>
                            <th class="px-4 py-3">Situación</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-borde bg-superficie">
                        <tr v-for="(p, i) in predios" :key="i">
                            <td class="px-4 py-3 font-medium">{{ p.nombre }}</td>
                            <td class="px-4 py-3">{{ p.fecha }}</td>
                            <td class="px-4 py-3">{{ p.hora_inicio }} – {{ p.hora_fin }}</td>
                            <td class="px-4 py-3">
                                <span v-if="p.activo" class="font-semibold text-[var(--primario)]">Activa</span>
                                <span v-else class="text-texto-suave">Liberada</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Pago y comprobante -->
        <section class="mb-10">
            <h2 class="mb-4 text-lg font-semibold text-[var(--primario)]">Pago</h2>

            <!-- Subir comprobante -->
            <form
                v-if="puedePagar"
                class="grid max-w-3xl gap-4 rounded-xl p-4 ring-1 ring-borde"
                @submit.prevent="pagar"
            >
                <p class="text-sm text-texto-suave">
                    Sube la foto o el PDF del comprobante de pago. Solo se puede subir uno por solicitud.
                </p>

                <label class="block text-sm font-medium">
                    Tipo de préstamo
                    <select v-model="formPago.tipo_prestamo" :class="campo">
                        <option value="cobrado">Cobrado (según la tarifa del predio)</option>
                        <option value="gratuito">Gratuito (sin costo)</option>
                    </select>
                    <span v-if="formPago.errors.tipo_prestamo" class="text-sm text-red-600">{{ formPago.errors.tipo_prestamo }}</span>
                </label>

                <label class="block text-sm font-medium">
                    Comprobante (PDF, JPG o PNG, máximo 5 MB)
                    <input type="file" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 block w-full text-sm" @change="alElegirComprobante" />
                    <span v-if="formPago.errors.comprobante" class="text-sm text-red-600">{{ formPago.errors.comprobante }}</span>
                </label>

                <div>
                    <button
                        type="submit"
                        :disabled="formPago.processing || !formPago.comprobante"
                        class="rounded-lg bg-[var(--primario)] px-5 py-2.5 text-sm font-semibold text-white disabled:bg-gray-400"
                    >
                        {{ formPago.processing ? 'Subiendo…' : 'Registrar pago' }}
                    </button>
                </div>
            </form>

            <!-- Comprobante ya subido: miniatura que abre la ventana -->
            <div v-else-if="comprobante" class="flex flex-wrap items-center gap-5">
                <button
                    type="button"
                    class="rounded-xl bg-fondo p-3 text-left ring-1 ring-borde hover:ring-[var(--primario)]"
                    @click="mostrarComprobante = true"
                >
                    <span class="block text-sm font-semibold text-[var(--primario)]">Ver comprobante</span>
                    <span class="block text-xs text-texto-suave">Haz clic para abrir la foto</span>
                </button>

                <div class="text-sm">
                    <p><span class="font-semibold">Monto pagado:</span> Bs. {{ comprobante.monto }}</p>
                    <p class="text-texto-suave">{{ etiquetasTipoPrestamo[comprobante.tipo_prestamo] ?? comprobante.tipo_prestamo }}</p>
                </div>
            </div>

            <p v-else class="text-sm text-texto-suave">Todavía no hay comprobante de pago para esta solicitud.</p>

            <ComprobanteModal
                v-if="mostrarComprobante && comprobante"
                :url="comprobante.url"
                :monto="comprobante.monto"
                :tipo-prestamo="comprobante.tipo_prestamo"
                @cerrar="mostrarComprobante = false"
            />
        </section>

        <!-- Decano: aprueba directamente -->
        <section class="mb-10">
            <h2 class="mb-4 text-lg font-semibold text-[var(--primario)]">Decisión del Decano</h2>

            <div v-if="puedeDecidir" class="grid max-w-3xl gap-4 rounded-xl p-4 ring-1 ring-borde">
                <label class="block text-sm font-medium">
                    Comentario (opcional)
                    <textarea v-model="formAprobar.comentario" rows="3" :class="campo" />
                    <span v-if="formAprobar.errors.comentario" class="text-sm text-red-600">{{ formAprobar.errors.comentario }}</span>
                </label>

                <div class="flex flex-wrap gap-3">
                    <button
                        type="button"
                        :disabled="formAprobar.processing"
                        class="rounded-lg bg-[var(--primario)] px-5 py-2.5 text-sm font-semibold text-white disabled:bg-gray-400"
                        @click="aprobar"
                    >
                        Aprobar solicitud
                    </button>
                </div>
            </div>

            <div v-if="reserva" class="mt-4 grid max-w-3xl gap-2 rounded-xl bg-fondo p-5 text-sm sm:grid-cols-3">
                <p><span class="font-semibold">Reserva:</span> {{ reserva.estado }}</p>
                <p><span class="font-semibold">Tipo:</span> {{ etiquetasTipoPrestamo[reserva.tipo_prestamo] ?? reserva.tipo_prestamo }}</p>
                <p><span class="font-semibold">Monto:</span> Bs. {{ reserva.monto_total }}</p>
            </div>

            <p v-if="!puedeDecidir && !reserva" class="text-sm text-texto-suave">
                {{ solicitud.estado === 'rechazada' ? 'Esta solicitud fue rechazada y sus fechas quedaron libres.' : 'Esperando el pago y la decisión del Decano.' }}
            </p>
        </section>

        <!-- Aprobada: enviar comprobante por WhatsApp -->
        <section v-if="whatsapp" class="mb-10">
            <h2 class="mb-4 text-lg font-semibold text-[var(--primario)]">Enviar comprobante</h2>
            <div class="grid max-w-3xl gap-3 rounded-xl p-4 ring-1 ring-borde">
                <p class="text-sm">
                    Celular del solicitante: <span class="font-semibold">{{ whatsapp.numero ?? 'no registrado' }}</span>
                </p>
                <p v-if="whatsapp.enviado_at" class="text-sm text-texto-suave">Último envío: {{ whatsapp.enviado_at }}</p>

                <div class="flex flex-wrap gap-3">
                    <button
                        type="button"
                        :disabled="!enlaceWhatsapp"
                        class="rounded-lg bg-green-600 px-5 py-2.5 text-sm font-semibold text-white disabled:bg-gray-400"
                        @click="enviarWhatsapp"
                    >
                        Enviar por WhatsApp
                    </button>
                    <a
                        v-if="comprobante"
                        :href="comprobante.url"
                        target="_blank"
                        class="rounded-lg px-5 py-2.5 text-sm font-semibold text-[var(--primario)] ring-1 ring-[var(--primario)] hover:bg-fondo"
                    >
                        Descargar comprobante
                    </a>
                </div>
                <p v-if="!enlaceWhatsapp" class="text-sm text-red-600">Registra el celular del solicitante para enviar por WhatsApp.</p>
            </div>
        </section>

        <!-- Rechazar -->
        <section v-if="puedeRechazar" class="mb-10">
            <button
                type="button"
                class="rounded-lg px-5 py-2.5 text-sm font-semibold text-red-600 ring-1 ring-red-600 hover:bg-red-50"
                @click="rechazar"
            >
                Rechazar solicitud
            </button>
        </section>

        <!-- Proveído (comentario del Decano) -->
        <section class="mb-10">
            <h2 class="mb-4 text-lg font-semibold text-[var(--primario)]">Comentario del Decano</h2>
            <p v-if="solicitud.proveido" class="max-w-3xl whitespace-pre-line rounded-xl bg-fondo p-4 text-sm">
                {{ solicitud.proveido }}
            </p>
            <p v-else class="text-sm text-texto-suave">Sin comentario.</p>
        </section>

        <!-- Respaldos -->
        <section class="mb-10">
            <h2 class="mb-4 text-lg font-semibold text-[var(--primario)]">Respaldos</h2>

            <ul v-if="respaldos.length" class="mb-6 space-y-2">
                <li
                    v-for="r in respaldos"
                    :key="r.id"
                    class="flex items-center justify-between rounded-lg px-4 py-3 text-sm ring-1 ring-borde"
                >
                    <span>{{ etiquetasTipo[r.tipo] ?? r.tipo }}</span>
                    <a :href="r.url" target="_blank" class="font-semibold text-[var(--primario)] hover:underline">Ver archivo</a>
                </li>
            </ul>
            <p v-else class="mb-6 text-sm text-texto-suave">Esta solicitud todavía no tiene respaldos.</p>

            <form
                v-if="puedeSubirRespaldo"
                class="grid max-w-3xl gap-4 rounded-xl p-4 ring-1 ring-borde sm:grid-cols-3"
                @submit.prevent="subirRespaldo"
            >
                <label class="block text-sm font-medium">
                    Tipo
                    <select v-model="formRespaldo.tipo" :class="campo">
                        <option value="carta">Carta al Decano</option>
                        <option value="proveido">Proveído</option>
                        <option value="titulo">Título</option>
                        <option value="acta">Acta</option>
                        <option value="otro">Otro</option>
                    </select>
                </label>

                <label class="block text-sm font-medium sm:col-span-2">
                    Archivo (PDF, JPG o PNG, máximo 5 MB)
                    <input type="file" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 block w-full text-sm" @change="alElegirArchivo" />
                    <span v-if="formRespaldo.errors.archivo" class="text-sm text-red-600">{{ formRespaldo.errors.archivo }}</span>
                </label>

                <div class="sm:col-span-3">
                    <button
                        type="submit"
                        :disabled="formRespaldo.processing || !formRespaldo.archivo"
                        class="rounded-lg bg-[var(--primario)] px-5 py-2.5 text-sm font-semibold text-white disabled:bg-gray-400"
                    >
                        Subir respaldo
                    </button>
                </div>
            </form>
        </section>
    </PanelLayout>
</template>
