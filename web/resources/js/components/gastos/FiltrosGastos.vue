<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { Filter, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import GastoController from '@/actions/App/Http/Controllers/GastoController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Categoria, FiltrosGastos } from '@/types';

const props = defineProps<{
    filtros: FiltrosGastos;
    categorias: Categoria[];
}>();

const page = usePage();
const errors = computed(() => page.props.errors);
const processing = ref(false);

const filtrando = computed(
    () =>
        props.filtros.inicio !== null ||
        props.filtros.fim !== null ||
        props.filtros.categoria_id !== null,
);

/**
 * Envia os filtros pela URL, sem os vazios: ?categoria=3, e não
 * ?inicio=&fim=&categoria=3. O <Form> do Inertia, em GET, monta a URL antes
 * de aplicar o transform, por isso o envio é feito aqui.
 */
function filtrar(evento: Event) {
    const dados = Object.fromEntries(
        [...new FormData(evento.target as HTMLFormElement)].filter(
            ([, valor]) => valor !== '',
        ),
    ) as Record<string, string>;

    router.get(GastoController.index.url(), dados, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => (processing.value = true),
        onFinish: () => (processing.value = false),
    });
}
</script>

<template>
    <form
        class="grid gap-4 rounded-xl border border-sidebar-border/70 p-4 sm:grid-cols-[1fr_1fr_1fr_auto] sm:items-start dark:border-sidebar-border"
        aria-label="Filtrar gastos"
        @submit.prevent="filtrar"
    >
        <div class="grid gap-2">
            <Label for="inicio">De</Label>
            <Input
                id="inicio"
                name="inicio"
                type="date"
                :default-value="filtros.inicio ?? undefined"
            />
            <InputError :message="errors.inicio" />
        </div>

        <div class="grid gap-2">
            <Label for="fim">Até</Label>
            <Input
                id="fim"
                name="fim"
                type="date"
                :default-value="filtros.fim ?? undefined"
            />
            <InputError :message="errors.fim" />
        </div>

        <div class="grid gap-2">
            <Label for="categoria">Categoria</Label>
            <select
                id="categoria"
                name="categoria"
                class="h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30"
            >
                <option value="" :selected="filtros.categoria_id === null">
                    Todas
                </option>
                <option
                    v-for="categoria in categorias"
                    :key="categoria.id"
                    :value="categoria.id"
                    :selected="categoria.id === filtros.categoria_id"
                >
                    {{ categoria.nome }}
                </option>
            </select>
            <InputError :message="errors.categoria" />
        </div>

        <div class="flex items-center gap-2 sm:mt-[22px]">
            <Button
                type="submit"
                variant="secondary"
                :disabled="processing"
                data-test="filtrar"
            >
                <Filter />
                Filtrar
            </Button>
            <Button
                v-if="filtrando"
                variant="ghost"
                as-child
                data-test="limpar-filtros"
            >
                <Link :href="GastoController.index()">
                    <X />
                    Limpar
                </Link>
            </Button>
        </div>
    </form>
</template>
