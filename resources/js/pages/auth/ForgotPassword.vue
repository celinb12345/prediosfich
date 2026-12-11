<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{ status?: string | null }>();

const form = useForm({ email: '' });

const enviar = () => form.post('/forgot-password');
</script>

<template>
    <AuthLayout title="Recuperar contraseña" description="Te enviaremos un código a tu correo">
        <Head title="Recuperar contraseña" />

        <div v-if="status" class="mb-4 text-center text-sm font-medium text-green-600">{{ status }}</div>

        <form class="space-y-6" @submit.prevent="enviar">
            <div class="grid gap-2">
                <Label for="email">Correo electrónico</Label>
                <Input id="email" v-model="form.email" type="email" autofocus required placeholder="correo@ejemplo.com" />
                <InputError :message="form.errors.email" />
            </div>

            <Button class="w-full" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                Enviar código
            </Button>
        </form>

        <p class="mt-6 text-center text-sm">
            <a href="/login" class="text-[var(--primario)] hover:underline">Volver a iniciar sesión</a>
        </p>
    </AuthLayout>
</template>