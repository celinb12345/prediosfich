<script setup lang="ts">
// Ruta en el proyecto: resources/js/components/panel/ComprobanteModal.vue
defineProps<{
    url: string;
    monto: string;
    tipoPrestamo: string;
}>();

const emit = defineEmits<{
    cerrar: [];
}>();
</script>

<template>
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4" @click.self="emit('cerrar')">
        <!-- Fondo difuminado -->
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" />

        <div class="relative max-h-full w-full max-w-2xl overflow-auto rounded-2xl bg-superficie p-5 shadow-2xl">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-[var(--primario)]">Comprobante de pago</h3>
                <button type="button" class="text-sm font-semibold text-texto-suave hover:underline" @click="emit('cerrar')">
                    Cerrar
                </button>
            </div>

            <img :src="url" alt="Comprobante de pago" class="mx-auto max-h-[60vh] w-auto rounded-lg object-contain" />

            <div class="mt-4 rounded-xl bg-fondo p-4 text-sm">
                <p>
                    <span class="font-semibold">Monto pagado:</span> Bs. {{ monto }}
                </p>
                <p class="text-texto-suave">
                    {{ tipoPrestamo === 'gratuito' ? 'Préstamo gratuito' : 'Préstamo cobrado' }}
                </p>
            </div>

            <div class="mt-4 flex flex-wrap gap-3">
                <a :href="url" target="_blank" class="rounded-lg px-4 py-2 text-sm font-semibold text-[var(--primario)] ring-1 ring-[var(--primario)]">
                    Abrir en otra pestaña
                </a>
            </div>
        </div>
    </div>
</template>
