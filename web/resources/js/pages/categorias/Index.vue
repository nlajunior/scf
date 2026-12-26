<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Pencil, Plus } from '@lucide/vue';
import CategoriaController from '@/actions/App/Http/Controllers/CategoriaController';
import ExcluirCategoria from '@/components/categorias/ExcluirCategoria.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { formatarMoeda } from '@/lib/formatacao';
import type { CategoriaComLimite } from '@/types';

defineProps<{
    categorias: CategoriaComLimite[];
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
    <Head title="Categorias" />

    <div class="flex flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Categorias"
                description="Organize seus gastos em categorias"
            />
            <Button as-child>
                <Link :href="CategoriaController.create()">
                    <Plus />
                    Nova categoria
                </Link>
            </Button>
        </div>

        <ul
            v-if="categorias.length"
            class="divide-y rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
            data-test="lista-categorias"
        >
            <li
                v-for="categoria in categorias"
                :key="categoria.id"
                class="flex items-center justify-between gap-2 py-2 pr-2 pl-4"
            >
                <div class="min-w-0">
                    <p class="truncate">{{ categoria.nome }}</p>
                    <p
                        v-if="categoria.limite_mensal"
                        class="truncate text-sm text-muted-foreground"
                        data-test="limite"
                    >
                        Limite de
                        {{ formatarMoeda(categoria.limite_mensal) }} por mês
                    </p>
                </div>
                <div class="flex shrink-0 items-center">
                    <Button
                        variant="ghost"
                        size="icon"
                        as-child
                        :aria-label="`Editar ${categoria.nome}`"
                    >
                        <Link :href="CategoriaController.edit(categoria.id)">
                            <Pencil />
                        </Link>
                    </Button>
                    <ExcluirCategoria :categoria="categoria" />
                </div>
            </li>
        </ul>

        <p v-else class="text-sm text-muted-foreground">
            Você ainda não tem categorias.
        </p>
    </div>
</template>
