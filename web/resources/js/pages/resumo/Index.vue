<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    CircleAlert,
    ChevronLeft,
    ChevronRight,
    TriangleAlert,
} from '@lucide/vue';
import { computed } from 'vue';
import GastoController from '@/actions/App/Http/Controllers/GastoController';
import ResumoController from '@/actions/App/Http/Controllers/ResumoController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatarMes, formatarMoeda, somarMeses } from '@/lib/formatacao';

type TotalCategoria = {
    id: number;
    nome: string;
    /** Limite mensal, ou nulo quando a categoria não tem limite. */
    limite: string | null;
    total: string;
};

type AvisoLimite = {
    categoria_id: number;
    nome: string;
    limite: string;
    total: string;
    percentual: number;
    /** De 80% a 100% do limite: proximo; acima: ultrapassado (D07). */
    faixa: 'proximo' | 'ultrapassado';
};

const props = defineProps<{
    /** Mês do resumo, "aaaa-mm". */
    mes: string;
    mesAtual: string;
    inicio: string;
    fim: string;
    /** Texto decimal, como "1234.50" (RNF08). */
    total: string;
    categorias: TotalCategoria[];
    avisos: AvisoLimite[];
}>();

const avisoDa = (categoria: TotalCategoria) =>
    props.avisos.find((aviso) => aviso.categoria_id === categoria.id);

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Resumo', href: ResumoController.index() }],
    },
});

const page = usePage();
const nomeDoMes = computed(() => formatarMes(props.mes));

/**
 * Largura da barra de cada categoria, em % do total. Serve só para o
 * desenho: os valores exibidos continuam os textos vindos do servidor.
 */
function proporcao(total: string): number {
    const doMes = Number(props.total);

    return doMes > 0 ? Math.round((Number(total) / doMes) * 100) : 0;
}

function irPara(mes: string) {
    router.get(
        ResumoController.index.url(),
        mes === props.mesAtual ? {} : { mes },
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Resumo do mês" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            title="Resumo do mês"
            description="Quanto você gastou no mês e em quais categorias"
        />

        <div class="flex flex-wrap items-end gap-2" aria-label="Escolher mês">
            <Button
                variant="outline"
                size="icon"
                :aria-label="`Mês anterior: ${formatarMes(somarMeses(mes, -1))}`"
                data-test="mes-anterior"
                @click="irPara(somarMeses(mes, -1))"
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
                            const valor = (evento.target as HTMLInputElement)
                                .value;
                            if (valor) irPara(valor);
                        }
                    "
                />
            </div>
            <Button
                variant="outline"
                size="icon"
                :aria-label="`Próximo mês: ${formatarMes(somarMeses(mes, 1))}`"
                data-test="proximo-mes"
                @click="irPara(somarMeses(mes, 1))"
            >
                <ChevronRight />
            </Button>
            <Button
                v-if="mes !== mesAtual"
                variant="ghost"
                data-test="mes-atual"
                @click="irPara(mesAtual)"
            >
                Mês atual
            </Button>
        </div>
        <InputError :message="page.props.errors.mes" />

        <section
            class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
            aria-labelledby="titulo-total"
        >
            <h2
                id="titulo-total"
                class="text-sm text-muted-foreground first-letter:uppercase"
            >
                Total de {{ nomeDoMes }}
            </h2>
            <p
                class="mt-1 text-3xl font-semibold tabular-nums"
                data-test="total-do-mes"
            >
                {{ formatarMoeda(total) }}
            </p>
        </section>

        <div v-if="avisos.length" class="grid gap-2" data-test="avisos-limite">
            <Alert
                v-for="aviso in avisos"
                :key="aviso.categoria_id"
                :variant="
                    aviso.faixa === 'ultrapassado' ? 'destructive' : 'default'
                "
                :data-faixa="aviso.faixa"
            >
                <TriangleAlert v-if="aviso.faixa === 'ultrapassado'" />
                <CircleAlert v-else />
                <AlertTitle>
                    {{
                        aviso.faixa === 'ultrapassado'
                            ? `Limite de ${aviso.nome} ultrapassado`
                            : `${aviso.nome} perto do limite`
                    }}
                </AlertTitle>
                <AlertDescription>
                    {{ formatarMoeda(aviso.total) }} de
                    {{ formatarMoeda(aviso.limite) }} ({{ aviso.percentual }}%
                    do limite).
                </AlertDescription>
            </Alert>
        </div>

        <section v-if="categorias.length" aria-labelledby="titulo-categorias">
            <h2 id="titulo-categorias" class="mb-2 font-medium">
                Por categoria
            </h2>
            <ul
                class="divide-y rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
                data-test="totais-por-categoria"
            >
                <li
                    v-for="categoria in categorias"
                    :key="categoria.id"
                    class="px-4 py-3"
                >
                    <div class="flex items-center justify-between gap-4">
                        <Link
                            :href="
                                GastoController.index({
                                    query: {
                                        inicio,
                                        fim,
                                        categoria: categoria.id,
                                    },
                                })
                            "
                            class="min-w-0 truncate font-medium underline-offset-4 hover:underline"
                            data-test="categoria"
                        >
                            {{ categoria.nome }}
                        </Link>
                        <span
                            class="shrink-0 font-medium tabular-nums"
                            data-test="total-categoria"
                        >
                            {{ formatarMoeda(categoria.total) }}
                        </span>
                    </div>
                    <p
                        v-if="categoria.limite"
                        class="mt-1 text-sm"
                        :class="
                            avisoDa(categoria)?.faixa === 'ultrapassado'
                                ? 'text-destructive'
                                : avisoDa(categoria)
                                  ? 'text-amber-600 dark:text-amber-400'
                                  : 'text-muted-foreground'
                        "
                        data-test="limite-categoria"
                    >
                        Limite de {{ formatarMoeda(categoria.limite) }}
                    </p>
                    <div
                        class="mt-2 h-1.5 overflow-hidden rounded-full bg-muted"
                        aria-hidden="true"
                    >
                        <div
                            class="h-full rounded-full bg-primary"
                            :style="{ width: `${proporcao(categoria.total)}%` }"
                        />
                    </div>
                </li>
            </ul>
        </section>

        <p
            v-else
            class="text-sm text-muted-foreground"
            data-test="mes-sem-gastos"
        >
            Nenhum gasto registrado em {{ nomeDoMes }}.
        </p>
    </div>
</template>
