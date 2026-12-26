<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import CategoriaController from '@/actions/App/Http/Controllers/CategoriaController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import type { RouteFormDefinition } from '@/wayfinder';

defineProps<{
    acao: RouteFormDefinition<'post'>;
    nome?: string;
    textoDoBotao: string;
}>();
</script>

<template>
    <Form
        v-bind="acao"
        class="max-w-md space-y-6"
        v-slot="{ errors, processing }"
    >
        <div class="grid gap-2">
            <Label for="nome">Nome</Label>
            <Input
                id="nome"
                name="nome"
                :default-value="nome"
                required
                minlength="2"
                maxlength="50"
                autofocus
                autocomplete="off"
                placeholder="Ex.: Mercado"
            />
            <InputError :message="errors.nome" />
        </div>

        <div class="flex items-center gap-4">
            <Button :disabled="processing" data-test="salvar-categoria">
                <Spinner v-if="processing" />
                {{ textoDoBotao }}
            </Button>
            <Button variant="ghost" as-child>
                <Link :href="CategoriaController.index()">Cancelar</Link>
            </Button>
        </div>
    </Form>
</template>
