<script setup lang="ts">
// Ruta en el proyecto: resources/js/pages/panel/mis-pagos/Index.vue
// Reemplaza el archivo completo. Sin cuotas ni QR: pagar al contado subiendo el comprobante.
import PanelLayout from '@/components/panel/PanelLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface ReservaVista {
    id: number;
    referencia: string;
    predios: string;
    monto_total: string;
    situacion: string;
    comprobante_at: string | null;
    puede_pagar: boolean;
}

defineProps<{
    usuario: { name: string; rol: string };
    reservas: ReservaVista[];
    beneficios: { descripcion: string; fecha: string }[];
    sanciones: { motivo: string; fecha: string; estado: string }[];
}>();

const abiertaId = ref<number | null>(null);

const form = useForm({
    comprobante: null as File | null,
});

function abrir(id: number) {
    abiertaId.value = abiertaId.value === id ? null : id;
    form.reset();
    form.clearErrors();
}

function alElegirArchivo(evento: Event) {
    form.comprobante = (evento.target as HTMLInputElement).files?.[0] ?? null;
}

function pagar(id: number) {
    form.post(`/panel/pagos/${id}/comprobante`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            abiertaId.value = null;
            form.reset();
        },
    });
}

function claseSituacion(situacion: string): string {
    if (situacion === 'Aprobado por el Decano') return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
    if (situacion === 'Rechazada') return 'bg-red-50 text-red-700 ring-red-200';
    if (situacion === 'Pendiente de pago') return 'bg-amber-50 text-amber-800 ring-amber-200';
    return 'bg-fondo text-texto-suave ring-borde';
}
</script>

<template>
    <PanelLayout titulo="Mis pagos" :usuario="usuario">
        <p class="mb-6 text-sm text-texto-suave">
            Paga al contado y sube la foto o el PDF de tu comprobante. Tu pago queda pendiente hasta que el Decano apruebe la solicitud.
        </p>

        <h2 class="mb-4 text-lg font-semibold text-[var(--primario)]">Mis reservas</h2>

        <div class="mb-10 grid gap-4">
            <div v-for="r in reservas" :key="r.id" class="rounded-xl p-5 ring-1 ring-borde">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold">{{ r.referencia }}</p>
                        <p class="text-sm text-texto-suave">{{ r.predios }}</p>
                        <p class="mt-2 text-sm"><span class="font-semibold">Total:</span> Bs {{ r.monto_total }}</p>
                        <p v-if="r.comprobante_at" class="text-sm text-texto-suave">Comprobante subido: {{ r.comprobante_at }}</p>
                    </div>
                    <span :class="['rounded-full px-2.5 py-1 text-xs font-semibold ring-1', claseSituacion(r.situacion)]">
                        {{ r.situacion }}
                    </span>
                </div>

                <div v-if="r.puede_pagar" class="mt-4">
                    <button
                        v-if="abiertaId !== r.id"
                        type="button"
                        class="rounded-lg bg-[var(--primario)] px-5 py-2.5 text-sm font-semibold text-white"
                        @click="abrir(r.id)"
                    >
                        Pagar al contado · Bs {{ r.monto_total }}
                    </button>

                    <form v-else class="grid max-w-xl gap-3 rounded-xl bg-fondo p-4" @submit.prevent="pagar(r.id)">
                        <label class="block text-sm font-medium">
                            Comprobante de pago (PDF, JPG o PNG, máximo 5 MB)
                            <input type="file" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 block w-full text-sm" @change="alElegirArchivo" />
                            <span v-if="form.errors.comprobante" class="text-sm text-red-600">{{ form.errors.comprobante }}</span>
                        </label>
                        <div class="flex flex-wrap gap-3">
                            <button
                                type="submit"
                                :disabled="form.processing || !form.comprobante"
                                class="rounded-lg bg-[var(--primario)] px-5 py-2.5 text-sm font-semibold text-white disabled:bg-gray-400"
                            >
                                {{ form.processing ? 'Subiendo…' : 'Enviar comprobante' }}
                            </button>
                            <button type="button" class="text-sm font-semibold text-texto-suave hover:underline" @click="abrir(r.id)">
                                Cancelar
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <p v-if="reservas.length === 0" class="text-sm text-texto-suave">No tienes reservas con pago.</p>
        </div>

        <h2 class="mb-4 text-lg font-semibold text-[var(--primario)]">Mis beneficios</h2>
        <ul class="mb-10 grid gap-2">
            <li v-for="(b, i) in beneficios" :key="i" class="rounded-xl px-4 py-3 text-sm ring-1 ring-borde">
                {{ b.descripcion }} <span class="text-texto-suave">· {{ b.fecha }}</span>
            </li>
            <li v-if="beneficios.length === 0" class="text-sm text-texto-suave">Sin beneficios.</li>
        </ul>

        <h2 class="mb-4 text-lg font-semibold text-[var(--primario)]">Mis sanciones</h2>
        <ul class="grid gap-2">
            <li v-for="(s, i) in sanciones" :key="i" class="rounded-xl px-4 py-3 text-sm ring-1 ring-borde">
                {{ s.motivo }} <span class="text-texto-suave">· {{ s.fecha }} · {{ s.estado }}</span>
            </li>
            <li v-if="sanciones.length === 0" class="text-sm text-texto-suave">Sin sanciones.</li>
        </ul>
    </PanelLayout>
</template>
