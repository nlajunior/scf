<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import CategoriaController from '@/actions/App/Http/Controllers/CategoriaController';
import GastoController from '@/actions/App/Http/Controllers/GastoController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { valorParaCampo } from '@/lib/formatacao';
import type { Categoria, GastoEdicao } from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

defineProps<{
    acao: RouteFormDefinition<'post'>;
    categorias: Categoria[];
    /** Data de hoje no fuso da aplicação, no formato aaaa-mm-dd. */
    hoje: string;
    gasto?: GastoEdicao;
    textoDoBotao: string;
}>();
</script>

<template>
    <div
        v-if="!categorias.length"
        class="max-w-md space-y-4 rounded-lg border p-4 text-sm"
    >
        <p>Você precisa de pelo menos uma categoria para registrar gastos.</p>
        <Button as-child>
            <Link :href="CategoriaController.create()">Criar categoria</Link>
        </Button>
    </div>

    <Form
        v-else
        v-bind="acao"
        class="max-w-md space-y-6"
        v-slot="{ errors, processing }"
    >
        <div class="grid gap-2">
            <Label for="descricao">Descrição</Label>
            <Input
                id="descricao"
                name="descricao"
                :default-value="gasto?.descricao"
                required
                minlength="3"
                maxlength="255"
                autofocus
                autocomplete="off"
                placeholder="Ex.: Compras do mês"
            />
            <InputError :message="errors.descricao" />
        </div>

        <div class="grid gap-2">
            <Label for="valor">Valor (R$)</Label>
            <Input
                id="valor"
                name="valor"
                :default-value="gasto ? valorParaCampo(gasto.valor) : undefined"
                required
                inputmode="decimal"
                autocomplete="off"
                placeholder="0,00"
            />
            <InputError :message="errors.valor" />
        </div>

        <div class="grid gap-2">
            <Label for="data">Data</Label>
            <Input
                id="data"
                name="data"
                type="date"
                :default-value="gasto?.data ?? hoje"
                :max="hoje"
                required
            />
            <InputError :message="errors.data" />
        </div>

        <div class="grid gap-2">
            <Label for="categoria_id">Categoria</Label>
            <select
                id="categoria_id"
                name="categoria_id"
                required
                class="h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30"
            >
                <option value="" :selected="!gasto" disabled>
                    Escolha uma categoria
                </option>
                <option
                    v-for="categoria in categorias"
                    :key="categoria.id"
                    :value="categoria.id"
                    :selected="categoria.id === gasto?.categoria_id"
                >
                    {{ categoria.nome }}
                </option>
            </select>
            <InputError :message="errors.categoria_id" />
        </div>

        <div class="flex items-center gap-4">
            <Button :disabled="processing" data-test="salvar-gasto">
                <Spinner v-if="processing" />
                {{ textoDoBotao }}
            </Button>
            <Button variant="ghost" as-child>
                <Link :href="GastoController.index()">Cancelar</Link>
            </Button>
        </div>
    </Form>
</template>
