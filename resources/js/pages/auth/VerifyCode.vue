<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{ email: string; status?: string | null }>();

const form = useForm({ codigo: '' });

const verificar = () => form.post('/forgot-password/verificar');
</script>

<template>
    <AuthLayout title="Ingresa el código" :description="`Enviamos un código de 6 dígitos a ${email}`">
        <Head title="Ingresa el código" />

        <div v-if="status" class="mb-4 text-center text-sm font-medium text-green-600">{{ status }}</div>

        <form class="space-y-6" @submit.prevent="verificar">
            <div class="grid gap-2">
                <Label for="codigo">Código</Label>
                <Input id="codigo" v-model="form.codigo" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus required placeholder="123456" />
                <InputError :message="form.errors.codigo" />
            </div>

            <Button class="w-full" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                Verificar código
            </Button>
        </form>

        <p class="mt-6 text-center text-sm">
            <a href="/forgot-password" class="text-[var(--primario)] hover:underline">Pedir otro código</a>
        </p>
    </AuthLayout>
</template>