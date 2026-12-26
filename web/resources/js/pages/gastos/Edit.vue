<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import GastoController from '@/actions/App/Http/Controllers/GastoController';
import FormularioGasto from '@/components/gastos/FormularioGasto.vue';
import Heading from '@/components/Heading.vue';
import type { Categoria, GastoEdicao } from '@/types';

defineProps<{
    gasto: GastoEdicao;
    categorias: Categoria[];
    hoje: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Gastos', href: GastoController.index() }],
    },
});
</script>

<template>
    <Head :title="`Editar ${gasto.descricao}`" />

    <div class="flex flex-col gap-6 p-4">
        <Heading title="Editar gasto" />
        <FormularioGasto
            :acao="GastoController.update.form(gasto.id)"
            :categorias="categorias"
            :hoje="hoje"
            :gasto="gasto"
            texto-do-botao="Salvar"
        />
    </div>
</template>
