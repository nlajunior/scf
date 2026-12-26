<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Plus } from '@lucide/vue';
import { computed } from 'vue';
import GastoController from '@/actions/App/Http/Controllers/GastoController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import GraficoGastosPorDia from '@/components/painel/GraficoGastosPorDia.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    formatarData,
    formatarMes,
    formatarMoeda,
    somarMeses,
} from '@/lib/formatacao';
import { dashboard } from '@/routes';

type Dia = { data: string; total: string };

type UltimoGasto = {
    id: number;
    descricao: string;
    /** Texto decimal, como "49.90" (RNF08). */
    valor: string;
    data: string;
    categoria: string;
};

const props = defineProps<{
    /** Mês do painel, "aaaa-mm". */
    mes: string;
    mesAtual: string;
    /** Categoria filtrada, ou nulo para todas. */
    categoria: number | null;
    inicio: string;
    fim: string;
    total: string;
    dias: Dia[];
    ultimos: UltimoGasto[];
    categorias: { id: number; nome: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Painel', href: dashboard() }],
    },
});

const page = usePage();
const nomeDoMes = computed(() => formatarMes(props.mes));
const nomeDaCategoria = computed(
    () => props.categorias.find((c) => c.id === props.categoria)?.nome,
);

// Filtros na URL (RF24): o mês atual e "todas as categorias" ficam de fora.
function filtrar(filtros: { mes?: string; categoria?: number | null }) {
    const mes = filtros.mes ?? props.mes;
    const categoria =
        filtros.categoria === undefined ? props.categoria : filtros.categoria;

    router.get(
        dashboard.url(),
        {
            ...(mes !== props.mesAtual ? { mes } : {}),
            ...(categoria ? { categoria } : {}),
        },
        { preserveScroll: true, preserveState: true },
    );
}

// "Ver todos": a lista de gastos com o mesmo período e categoria (CA7.5).
const verTodos = computed(() =>
    GastoController.index({
        query: {
            inicio: props.inicio,
            fim: props.fim,
            ...(props.categoria ? { categoria: props.categoria } : {}),
        },
    }),
);
</script>

<template>
    <Head title="Painel" />

    <div class="flex flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Painel"
                description="Como estão os seus gastos no mês"
            />
            <Button as-child>
                <Link :href="GastoController.create()">
                    <Plus />
                    Novo gasto
                </Link>
            </Button>
        </div>

        <div
            class="flex flex-wrap items-end gap-x-4 gap-y-3"
            data-test="filtros-painel"
        >
            <div class="flex items-end gap-2" aria-label="Escolher mês">
                <Button
                    variant="outline"
                    size="icon"
                    :aria-label="`Mês anterior: ${formatarMes(somarMeses(mes, -1))}`"
                    data-test="mes-anterior"
                    @click="filtrar({ mes: somarMeses(mes, -1) })"
                >
                    <ChevronLeft />
                </Button>
                <div class="grid gap-2">
                    <Label for="mes" class="sr-only">Mês</Label>
                    <Input
                        id="mes"
                        name="mes"
                        type="month"
                        class="w-52"
                        :model-value="mes"
                        @change="
                            (evento: Event) => {
                                const valor = (
                                    evento.target as HTMLInputElement
                                ).value;
                                if (valor) filtrar({ mes: valor });
                            }
                        "
                    />
                </div>
                <Button
                    variant="outline"
                    size="icon"
                    :aria-label="`Próximo mês: ${formatarMes(somarMeses(mes, 1))}`"
                    data-test="proximo-mes"
                    @click="filtrar({ mes: somarMeses(mes, 1) })"
                >
                    <ChevronRight />
                </Button>
            </div>

            <div class="grid min-w-40 flex-1 gap-2 sm:max-w-56 sm:flex-none">
                <Label for="categoria">Categoria</Label>
                <select
                    id="categoria"
                    name="categoria"
                    class="h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30"
                    @change="
                        (evento: Event) => {
                            const valor = (evento.target as HTMLSelectElement)
                                .value;
                            filtrar({
                                categoria: valor ? Number(valor) : null,
                            });
                        }
                    "
                >
                    <option value="" :selected="categoria === null">
                        Todas
                    </option>
                    <option
                        v-for="item in categorias"
                        :key="item.id"
                        :value="item.id"
                        :selected="item.id === categoria"
                    >
                        {{ item.nome }}
                    </option>
                </select>
            </div>

            <Button
                v-if="mes !== mesAtual || categoria"
                variant="ghost"
                data-test="limpar-filtros"
                @click="filtrar({ mes: mesAtual, categoria: null })"
            >
                Mês atual, todas
            </Button>
        </div>
        <InputError :message="page.props.errors.mes" />
        <InputError :message="page.props.errors.categoria" />

        <section
            class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
            aria-labelledby="titulo-grafico"
        >
            <h2
                id="titulo-grafico"
                class="text-sm text-muted-foreground first-letter:uppercase"
            >
                Total de {{ nomeDoMes
                }}<template v-if="nomeDaCategoria">
                    em {{ nomeDaCategoria }}</template
                >
            </h2>
            <p
                class="mt-1 text-3xl font-semibold tabular-nums"
                data-test="total-do-mes"
            >
                {{ formatarMoeda(total) }}
            </p>

            <GraficoGastosPorDia
                v-if="ultimos.length"
                class="mt-4"
                :dias="dias"
                :mes="mes"
                :total="total"
            />
        </section>

        <section v-if="ultimos.length" aria-labelledby="titulo-ultimos">
            <div class="mb-2 flex items-center justify-between gap-4">
                <h2 id="titulo-ultimos" class="font-medium">Últimos gastos</h2>
                <Link
                    :href="verTodos"
                    class="text-sm underline-offset-4 hover:underline"
                    data-test="ver-todos"
                >
                    Ver todos
                </Link>
            </div>
            <ul
                class="divide-y rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
                data-test="ultimos-gastos"
            >
                <li
                    v-for="gasto in ultimos"
                    :key="gasto.id"
                    class="flex items-center gap-4 px-4 py-2"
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
                </li>
            </ul>
        </section>

        <p
            v-else
            class="text-sm text-muted-foreground"
            data-test="mes-sem-gastos"
        >
            Nenhum gasto registrado em {{ nomeDoMes
            }}<template v-if="nomeDaCategoria">
                em {{ nomeDaCategoria }}</template
            >.
        </p>
    </div>
</template>
