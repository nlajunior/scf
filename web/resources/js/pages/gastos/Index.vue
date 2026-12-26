<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Pencil, Plus } from '@lucide/vue';
import { computed } from 'vue';
import GastoController from '@/actions/App/Http/Controllers/GastoController';
import ExcluirGasto from '@/components/gastos/ExcluirGasto.vue';
import ExportarGastos from '@/components/gastos/ExportarGastos.vue';
import FiltrosGastos from '@/components/gastos/FiltrosGastos.vue';
import Heading from '@/components/Heading.vue';
import Paginacao from '@/components/Paginacao.vue';
import { Button } from '@/components/ui/button';
import { formatarData, formatarMoeda } from '@/lib/formatacao';
import type {
    Categoria,
    FiltrosGastos as Filtros,
    Gasto,
    Paginado,
} from '@/types';

const props = defineProps<{
    gastos: Paginado<Gasto>;
    filtros: Filtros;
    categorias: Categoria[];
}>();

const filtrando = computed(
    () =>
        props.filtros.inicio !== null ||
        props.filtros.fim !== null ||
        props.filtros.categoria_id !== null,
);

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Gastos', href: GastoController.index() }],
    },
});
</script>

<template>
    <Head title="Gastos" />

    <div class="flex flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Gastos"
                description="Seus gastos, do mais recente ao mais antigo"
            />
            <div class="flex flex-wrap gap-2">
                <ExportarGastos v-if="gastos.data.length" :filtros="filtros" />
                <Button as-child>
                    <Link :href="GastoController.create()">
                        <Plus />
                        Novo gasto
                    </Link>
                </Button>
            </div>
        </div>

        <FiltrosGastos :filtros="filtros" :categorias="categorias" />

        <ul
            v-if="gastos.data.length"
            class="divide-y rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
            data-test="lista-gastos"
        >
            <li
                v-for="gasto in gastos.data"
                :key="gasto.id"
                class="flex items-center gap-2 py-2 pr-2 pl-4"
            >
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium" data-test="descricao">
                        {{ gasto.descricao }}
                    </p>
                    <p class="truncate text-sm text-muted-foreground">
                        <span data-test="data">{{
                            formatarData(gasto.data)
                        }}</span>
                        · {{ gasto.categoria }}
                    </p>
                </div>
                <span
                    class="shrink-0 font-medium tabular-nums"
                    data-test="valor"
                >
                    {{ formatarMoeda(gasto.valor) }}
                </span>
                <div class="flex shrink-0 items-center">
                    <Button
                        variant="ghost"
                        size="icon"
                        as-child
                        :aria-label="`Editar ${gasto.descricao}`"
                    >
                        <Link :href="GastoController.edit(gasto.id)">
                            <Pencil />
                        </Link>
                    </Button>
                    <ExcluirGasto :gasto="gasto" />
                </div>
            </li>
        </ul>

        <p
            v-else-if="filtrando"
            class="text-sm text-muted-foreground"
            data-test="sem-resultados"
        >
            Nenhum gasto encontrado com esses filtros.
        </p>

        <p v-else class="text-sm text-muted-foreground">
            Você ainda não registrou gastos.
        </p>

        <Paginacao :pagina="gastos" />
    </div>
</template>
