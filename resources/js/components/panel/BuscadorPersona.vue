<script setup lang="ts">
// Ruta en el proyecto: resources/js/components/panel/BuscadorPersona.vue
import { ref, watch } from 'vue';

interface PersonaResultado {
    id: number;
    nombre: string;
    apellido: string;
    tipo_persona: string | null;
}

const props = defineProps<{
    modelValue: number | string;
    error?: string;
}>();

const emit = defineEmits<{
    'update:modelValue': [valor: number | string];
}>();

const texto = ref('');
const resultados = ref<PersonaResultado[]>([]);
const elegida = ref<PersonaResultado | null>(null);
const buscando = ref(false);
let temporizador: ReturnType<typeof setTimeout> | undefined;
let version = 0;

watch(texto, (valor) => {
    clearTimeout(temporizador);

    if (valor.trim().length < 2) {
        resultados.value = [];
        return;
    }

    temporizador = setTimeout(() => buscar(valor), 300);
});

async function buscar(valor: string) {
    const actual = ++version;
    buscando.value = true;

    try {
        const respuesta = await fetch(`/panel/solicitantes/buscar-personas?q=${encodeURIComponent(valor.trim())}`, {
            headers: { Accept: 'application/json' },
        });

        if (actual === version && respuesta.ok) {
            resultados.value = await respuesta.json();
        }
    } finally {
        if (actual === version) {
            buscando.value = false;
        }
    }
}

function elegir(persona: PersonaResultado) {
    elegida.value = persona;
    resultados.value = [];
    texto.value = '';
    emit('update:modelValue', persona.id);
}

function quitar() {
    elegida.value = null;
    emit('update:modelValue', '');
}
</script>

<template>
    <div class="relative">
        <div v-if="elegida" class="flex items-center justify-between rounded-lg border border-borde px-3 py-2 text-sm">
            <span>
                <span class="font-semibold">{{ elegida.apellido }}, {{ elegida.nombre }}</span>
                <span v-if="elegida.tipo_persona" class="ml-2 rounded-full bg-fondo px-2 py-0.5 text-xs text-texto-suave">
                    {{ elegida.tipo_persona }}
                </span>
            </span>
            <button type="button" class="text-sm font-semibold text-red-600 hover:underline" @click="quitar">Cambiar</button>
        </div>

        <template v-else>
            <input
                v-model="texto"
                type="search"
                placeholder="Escribe el nombre, apellido o CI"
                class="mt-1 w-full rounded-lg border border-borde px-3 py-2 text-sm focus:border-[var(--primario)] focus:outline-none"
            />
            <p v-if="texto.trim().length < 2" class="mt-1 text-xs text-texto-suave">Escribe al menos 2 letras.</p>
            <p v-else-if="buscando" class="mt-1 text-xs text-texto-suave">Buscando…</p>

            <ul
                v-if="resultados.length"
                class="absolute z-30 mt-1 max-h-64 w-full overflow-auto rounded-lg bg-superficie shadow-lg ring-1 ring-borde"
            >
                <li v-for="p in resultados" :key="p.id">
                    <button
                        type="button"
                        class="flex w-full items-center justify-between px-3 py-2 text-left text-sm hover:bg-fondo"
                        @click="elegir(p)"
                    >
                        <span>{{ p.apellido }}, {{ p.nombre }}</span>
                        <span v-if="p.tipo_persona" class="rounded-full bg-fondo px-2 py-0.5 text-xs text-texto-suave">
                            {{ p.tipo_persona }}
                        </span>
                    </button>
                </li>
            </ul>
            <p v-else-if="texto.trim().length >= 2 && !buscando" class="mt-1 text-xs text-texto-suave">Sin resultados.</p>
        </template>

        <p v-if="error" class="mt-1 text-sm text-red-600">{{ error }}</p>
    </div>
</template>
