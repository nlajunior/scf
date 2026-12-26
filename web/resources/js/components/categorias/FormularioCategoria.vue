<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import CategoriaController from '@/actions/App/Http/Controllers/CategoriaController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { valorParaCampo } from '@/lib/formatacao';
import type { RouteFormDefinition } from '@/wayfinder';

defineProps<{
    acao: RouteFormDefinition<'post'>;
    nome?: string;
    limiteMensal?: string | null;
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

        <div class="grid gap-2">
            <Label for="limite_mensal">Limite mensal (R$, opcional)</Label>
            <Input
                id="limite_mensal"
                name="limite_mensal"
                :default-value="
                    limiteMensal ? valorParaCampo(limiteMensal) : undefined
                "
                inputmode="decimal"
                autocomplete="off"
                placeholder="Sem limite"
                aria-describedby="ajuda-limite"
            />
            <p id="ajuda-limite" class="text-sm text-muted-foreground">
                Vale para todos os meses. Você recebe um aviso ao chegar a 80%
                do limite e outro ao ultrapassá-lo. Deixe vazio para não usar
                limite.
            </p>
            <InputError :message="errors.limite_mensal" />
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
