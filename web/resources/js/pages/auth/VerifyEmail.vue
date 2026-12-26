<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        title: 'Confirme seu e-mail',
        description:
            'Enviamos um link de confirmação para o seu e-mail. Clique nele para começar a usar o sistema.',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="Confirmar e-mail" />

    <div
        v-if="status === 'verification-link-sent'"
        class="mb-4 text-center text-sm font-medium text-green-600"
        data-test="link-enviado"
    >
        Enviamos um novo link de confirmação para o seu e-mail.
    </div>

    <Form
        v-bind="send.form()"
        class="space-y-6 text-center"
        v-slot="{ processing }"
    >
        <Button
            :disabled="processing"
            variant="secondary"
            data-test="reenviar-link"
        >
            <Spinner v-if="processing" />
            Reenviar o link de confirmação
        </Button>

        <p class="text-sm text-muted-foreground">
            O link vale por 60 minutos. Digitou o e-mail errado?
            <TextLink :href="edit()">Corrija no perfil</TextLink>.
        </p>

        <TextLink :href="logout()" as="button" class="mx-auto block text-sm">
            Sair
        </TextLink>
    </Form>
</template>
