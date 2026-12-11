<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const form = useForm({
    password: '',
    password_confirmation: '',
});

const guardar = () => form.post('/forgot-password/nueva', {
    onFinish: () => form.reset('password', 'password_confirmation'),
});
</script>

<template>
    <AuthLayout title="Nueva contraseña" description="Escribe tu nueva contraseña">
        <Head title="Nueva contraseña" />

        <form class="space-y-6" @submit.prevent="guardar">
            <div class="grid gap-2">
                <Label for="password">Nueva contraseña</Label>
                <Input id="password" v-model="form.password" type="password" autofocus required autocomplete="new-password" />
                <InputError :message="form.errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Repite la contraseña</Label>
                <Input id="password_confirmation" v-model="form.password_confirmation" type="password" required autocomplete="new-password" />
            </div>

            <Button class="w-full" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                Guardar nueva contraseña
            </Button>
        </form>
    </AuthLayout>
</template>