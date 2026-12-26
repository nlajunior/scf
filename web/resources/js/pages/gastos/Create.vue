<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import GastoController from '@/actions/App/Http/Controllers/GastoController';
import FormularioGasto from '@/components/gastos/FormularioGasto.vue';
import Heading from '@/components/Heading.vue';
import type { Categoria } from '@/types';

defineProps<{
    categorias: Categoria[];
    hoje: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Gastos', href: GastoController.index() },
            { title: 'Novo gasto', href: GastoController.create() },
        ],
    },
});
</script>

<template>
    <Head title="Novo gasto" />

    <div class="flex flex-col gap-6 p-4">
        <Heading title="Novo gasto" />
        <FormularioGasto
            :acao="GastoController.store.form()"
            :categorias="categorias"
            :hoje="hoje"
            texto-do-botao="Cadastrar"
        />
    </div>
</template>
