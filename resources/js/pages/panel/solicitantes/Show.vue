<script setup lang="ts">
// Ruta en el proyecto: resources/js/pages/panel/solicitantes/Show.vue
// Reemplaza el archivo completo.
// Cambios: sin pago aquí (se registra en Pagos), sin estado "pagada",
// el Decano aprueba solo con comprobante, WhatsApp con Descargar, Abrir chat y Compartir (celular).
import ComprobanteModal from '@/components/panel/ComprobanteModal.vue';
import PanelLayout from '@/components/panel/PanelLayout.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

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
    vista: 'decano' | 'secretaria' | 'solicitante';
    puedeDecidir: boolean;
    puedeRechazar: boolean;
    comprobante: { monto: string; url: string } | null;
    tieneComprobante: boolean;
    gratuito: boolean;
    whatsapp: { numero: string | null; enviado_at: string | null } | null;
}>();

const campo =
    'mt-1 w-full rounded-lg border border-borde px-3 py-2 text-sm focus:border-[var(--primario)] focus:outline-none';

const etiquetasEstado: Record<string, string> = {
    pendiente: 'Pendiente',
    aprobada: 'Aprobada',
    rechazada: 'Rechazada',
};

// Decano: aprueba directamente, comentario opcional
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

// Comprobante en ventana difuminada (solo lectura)
const mostrarComprobante = ref(false);

// WhatsApp: número en formato Bolivia (591 + 8 dígitos)
const numeroWhatsapp = computed(() => {
    if (!props.whatsapp?.numero) {
        return null;
    }

    const solo = props.whatsapp.numero.replace(/\D/g, '');

    return solo.length === 8 ? `591${solo}` : solo;
});

const textoWhatsapp = computed(
    () =>
        `Hola, le enviamos el comprobante de pago de su solicitud ${props.solicitud.referencia}. ` +
        'Adjunte la foto que se le envía a continuación.',
);

// Abre el chat del solicitante con el mensaje escrito. La foto se adjunta a mano.
function abrirChat() {
    if (!numeroWhatsapp.value) {
        return;
    }

    window.open(
        `https://wa.me/${numeroWhatsapp.value}?text=${encodeURIComponent(textoWhatsapp.value)}`,
        '_blank',
        'noopener',
    );

    registrarEnvio();
}

// Descarga el comprobante a la computadora o celular
function descargarComprobante() {
    const enlace = document.createElement('a');
    enlace.href = props.comprobante!.url;
    enlace.download = `comprobante-${props.solicitud.referencia}`;
    document.body.appendChild(enlace);
    enlace.click();
    enlace.remove();
}

// Compartir (celular): abre el menú del sistema con la foto adjunta
const puedeCompartir = ref(false);

onMounted(() => {
    puedeCompartir.value =
        /Android|iPhone|iPad/i.test(navigator.userAgent) &&
        typeof navigator.share === 'function' &&
        typeof navigator.canShare === 'function';
});

async function compartirComprobante() {
    if (!props.comprobante) {
        return;
    }

    try {
        const respuesta = await fetch(props.comprobante.url, { credentials: 'same-origin' });
        const blob = await respuesta.blob();
        const archivo = new File([blob], `comprobante-${props.solicitud.referencia}.${blob.type.includes('pdf') ? 'pdf' : 'jpg'}`, {
            type: blob.type,
        });

        if (!navigator.canShare({ files: [archivo] })) {
            window.alert('Este celular no permite compartir el archivo. Usa Descargar comprobante.');
            return;
        }

        await navigator.share({ files: [archivo], text: textoWhatsapp.value });
        registrarEnvio();
    } catch (error) {
        // El usuario canceló el menú o hubo un error de red: no se registra el envío.
    }
}

function registrarEnvio() {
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

        <!-- Secretaría General: solo aviso, el pago se hace en el módulo Pagos -->
        <section v-if="vista === 'secretaria' && solicitud.estado === 'pendiente' && !tieneComprobante && !gratuito" class="mb-10">
            <p class="max-w-3xl rounded-xl bg-fondo p-4 text-sm">
                El pago al contado y el comprobante se registran en el módulo <span class="font-semibold">Pagos</span>.
            </p>
        </section>

        <!-- Solicitante: solo espera -->
        <section v-if="vista === 'solicitante' && solicitud.estado === 'pendiente'" class="mb-10">
            <p class="max-w-3xl rounded-xl bg-fondo p-4 text-sm">
                <template v-if="gratuito">Tu préstamo es gratuito. Espera la aprobación del Decano.</template>
                <template v-else-if="tieneComprobante">Tu comprobante ya fue recibido. Espera la aprobación del Decano.</template>
                <template v-else>Sube tu comprobante de pago en el módulo <span class="font-semibold">Pagos</span>. Luego espera la aprobación del Decano.</template>
            </p>
        </section>

        <!-- Decano y Secretaría: ver comprobante -->
        <section v-if="vista !== 'solicitante'" class="mb-10">
            <h2 class="mb-4 text-lg font-semibold text-[var(--primario)]">Comprobante de pago</h2>

            <div v-if="comprobante" class="flex flex-wrap items-center gap-5">
                <button
                    type="button"
                    class="rounded-xl bg-fondo p-3 text-left ring-1 ring-borde hover:ring-[var(--primario)]"
                    @click="mostrarComprobante = true"
                >
                    <span class="block text-sm font-semibold text-[var(--primario)]">Ver comprobante</span>
                    <span class="block text-xs text-texto-suave">Haz clic para abrir la foto</span>
                </button>
                <p class="text-sm"><span class="font-semibold">Monto:</span> Bs. {{ comprobante.monto }}</p>
            </div>
            <p v-else class="text-sm text-texto-suave">Todavía no hay comprobante de pago.</p>

            <ComprobanteModal
                v-if="mostrarComprobante && comprobante"
                :url="comprobante.url"
                :monto="comprobante.monto"
                tipo-prestamo="cobrado"
                @cerrar="mostrarComprobante = false"
            />
        </section>

        <!-- Decano: aprueba solo con comprobante -->
        <section v-if="vista === 'decano' && solicitud.estado === 'pendiente'" class="mb-10">
            <h2 class="mb-4 text-lg font-semibold text-[var(--primario)]">Decisión del Decano</h2>

            <div class="grid max-w-3xl gap-4 rounded-xl p-4 ring-1 ring-borde">
                <label class="block text-sm font-medium">
                    Comentario (opcional)
                    <textarea v-model="formAprobar.comentario" rows="3" :class="campo" :disabled="!puedeDecidir" />
                    <span v-if="formAprobar.errors.comentario" class="text-sm text-red-600">{{ formAprobar.errors.comentario }}</span>
                </label>
                <div>
                    <button
                        type="button"
                        :disabled="!puedeDecidir || formAprobar.processing"
                        class="rounded-lg bg-[var(--primario)] px-5 py-2.5 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:bg-gray-400"
                        @click="aprobar"
                    >
                        Aprobar solicitud
                    </button>
                </div>
                <p v-if="!tieneComprobante && !gratuito" class="text-sm text-red-600">
                    No se puede aprobar: la solicitud todavía no tiene comprobante de pago adjunto.
                </p>
            </div>
        </section>

        <p v-if="solicitud.estado === 'rechazada'" class="mb-10 text-sm text-texto-suave">
            Esta solicitud fue rechazada y sus fechas quedaron libres.
        </p>

        <!-- Aprobada con comprobante: enviar por WhatsApp -->
        <section v-if="vista === 'secretaria' && whatsapp && comprobante" class="mb-10">
            <h2 class="mb-4 text-lg font-semibold text-[var(--primario)]">Enviar comprobante por WhatsApp</h2>
            <div class="grid max-w-3xl gap-3 rounded-xl p-4 ring-1 ring-borde">
                <p class="text-sm">
                    Celular del solicitante: <span class="font-semibold">{{ whatsapp.numero ?? 'no registrado' }}</span>
                </p>
                <p v-if="whatsapp.enviado_at" class="text-sm text-texto-suave">Último envío: {{ whatsapp.enviado_at }}</p>

                <div class="flex flex-wrap gap-3">
                    <button
                        type="button"
                        class="rounded-lg px-5 py-2.5 text-sm font-semibold text-[var(--primario)] ring-1 ring-[var(--primario)] hover:bg-fondo"
                        @click="descargarComprobante"
                    >
                        Descargar comprobante
                    </button>
                    <button
                        type="button"
                        :disabled="!numeroWhatsapp"
                        class="rounded-lg bg-green-600 px-5 py-2.5 text-sm font-semibold text-white disabled:bg-gray-400"
                        @click="abrirChat"
                    >
                        Abrir chat de WhatsApp
                    </button>
                    <button
                        v-if="puedeCompartir"
                        type="button"
                        class="rounded-lg bg-[var(--primario)] px-5 py-2.5 text-sm font-semibold text-white"
                        @click="compartirComprobante"
                    >
                        Compartir
                    </button>
                </div>
                <p class="text-xs text-texto-suave">
                    Desde computadora: descarga el comprobante, abre el chat y adjúntalo. Desde celular: usa Compartir y elige WhatsApp.
                </p>
                <p v-if="!numeroWhatsapp" class="text-sm text-red-600">Registra el celular del solicitante para enviar por WhatsApp.</p>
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

        <!-- Comentario del Decano -->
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
