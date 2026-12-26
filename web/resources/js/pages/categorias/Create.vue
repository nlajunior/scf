<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import CategoriaController from '@/actions/App/Http/Controllers/CategoriaController';
import FormularioCategoria from '@/components/categorias/FormularioCategoria.vue';
import Heading from '@/components/Heading.vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Categorias', href: CategoriaController.index() },
            { title: 'Nova categoria', href: CategoriaController.create() },
        ],
    },
});
</script>

<template>
    <Head title="Nova categoria" />

    <div class="flex flex-col gap-6 p-4">
        <Heading title="Nova categoria" />
        <FormularioCategoria
            :acao="CategoriaController.store.form()"
            texto-do-botao="Cadastrar"
        />
    </div>
</template>
