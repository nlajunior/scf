<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import CategoriaController from '@/actions/App/Http/Controllers/CategoriaController';
import FormularioCategoria from '@/components/categorias/FormularioCategoria.vue';
import Heading from '@/components/Heading.vue';
import type { Categoria } from '@/types';

defineProps<{
    categoria: Categoria;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Categorias', href: CategoriaController.index() },
        ],
    },
});
</script>

<template>
    <Head :title="`Editar ${categoria.nome}`" />

    <div class="flex flex-col gap-6 p-4">
        <Heading title="Editar categoria" />
        <FormularioCategoria
            :acao="CategoriaController.update.form(categoria.id)"
            :nome="categoria.nome"
            texto-do-botao="Salvar"
        />
    </div>
</template>
