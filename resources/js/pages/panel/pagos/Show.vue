<script setup lang="ts">
// Ruta en el proyecto: resources/js/pages/panel/pagos/Show.vue
// Reemplaza el archivo completo. Pago al contado: subir el comprobante (una sola vez).
import PanelLayout from '@/components/panel/PanelLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    usuario: { name: string; rol: string };
    reserva: {
        id: number;
        referencia: string;
        solicitante: string;
        monto_total: string;
        situacion: string;
    };
    comprobante: { url: string; subido_at: string } | null;
    puedeSubir: boolean;
}>();

const form = useForm({
    comprobante: null as File | null,
});

function alElegirArchivo(evento: Event) {
    form.comprobante = (evento.target as HTMLInputElement).files?.[0] ?? null;
}

function subir() {
    form.post(`/panel/pagos/${props.reserva.id}/comprobante`, {
        forceFormData: true,
        preserveScroll: true,
    });
}
</script>

<template>
    <PanelLayout :titulo="`Pago de ${reserva.referencia}`" :usuario="usuario">
        <Link href="/panel/pagos" class="mb-6 inline-block text-sm font-semibold text-[var(--primario)] hover:underline">
            ← Volver a gestión de pagos
        </Link>

        <section class="mb-10 grid gap-3 rounded-xl bg-fondo p-5 text-sm sm:grid-cols-2 xl:grid-cols-3">
            <p><span class="font-semibold">Solicitante:</span> {{ reserva.solicitante }}</p>
            <p><span class="font-semibold">Monto a pagar:</span> Bs. {{ reserva.monto_total }}</p>
            <p><span class="font-semibold">Situación:</span> {{ reserva.situacion }}</p>
        </section>

        <section class="mb-10">
            <h2 class="mb-4 text-lg font-semibold text-[var(--primario)]">Comprobante de pago</h2>

            <form
                v-if="puedeSubir"
                class="grid max-w-xl gap-4 rounded-xl p-5 ring-1 ring-borde"
                @submit.prevent="subir"
            >
                <p class="text-sm text-texto-suave">
                    Pago al contado de Bs. {{ reserva.monto_total }}. Sube la foto o el PDF del comprobante (solo uno). El pago queda pendiente hasta que el Decano apruebe la solicitud.
                </p>

                <label class="block text-sm font-medium">
                    Comprobante (PDF, JPG o PNG, máximo 5 MB)
                    <input type="file" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 block w-full text-sm" @change="alElegirArchivo" />
                    <span v-if="form.errors.comprobante" class="text-sm text-red-600">{{ form.errors.comprobante }}</span>
                </label>

                <div>
                    <button
                        type="submit"
                        :disabled="form.processing || !form.comprobante"
                        class="rounded-lg bg-[var(--primario)] px-5 py-2.5 text-sm font-semibold text-white disabled:bg-gray-400"
                    >
                        {{ form.processing ? 'Subiendo…' : 'Pagar al contado' }}
                    </button>
                </div>
            </form>

            <div v-else-if="comprobante" class="flex flex-wrap items-center gap-5">
                <a
                    :href="comprobante.url"
                    target="_blank"
                    class="rounded-xl bg-fondo p-3 text-left ring-1 ring-borde hover:ring-[var(--primario)]"
                >
                    <span class="block text-sm font-semibold text-[var(--primario)]">Ver comprobante</span>
                    <span class="block text-xs text-texto-suave">Subido: {{ comprobante.subido_at }}</span>
                </a>
                <p class="text-sm text-texto-suave">
                    {{ reserva.situacion === 'Aprobado por el Decano' ? 'El Decano ya aprobó la solicitud.' : 'Pendiente de aprobación del Decano.' }}
                </p>
            </div>

            <p v-else class="text-sm text-texto-suave">Todavía no hay comprobante.</p>
        </section>
    </PanelLayout>
</template>
