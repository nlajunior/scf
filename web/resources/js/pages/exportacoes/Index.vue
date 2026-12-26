<script setup lang="ts">
import { Head, Link, usePoll } from '@inertiajs/vue3';
import { Download, LoaderCircle } from '@lucide/vue';
import { computed, watch } from 'vue';
import ExportacaoController from '@/actions/App/Http/Controllers/ExportacaoController';
import GastoController from '@/actions/App/Http/Controllers/GastoController';
import Heading from '@/components/Heading.vue';
import Paginacao from '@/components/Paginacao.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatarData, formatarDataHora } from '@/lib/formatacao';
import type { Exportacao, Paginado } from '@/types';

const props = defineProps<{
    exportacoes: Paginado<Exportacao>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Exportações', href: ExportacaoController.index() },
        ],
    },
});

/**
 * Enquanto alguma exportação estiver em processamento, a lista é
 * recarregada a cada 2 segundos, até o job terminar.
 */
const processando = computed(() =>
    props.exportacoes.data.some((e) => e.status === 'processando'),
);
const { start, stop } = usePoll(
    2000,
    { only: ['exportacoes'] },
    { autoStart: false },
);
watch(processando, (sim) => (sim ? start() : stop()), { immediate: true });

function descreverFiltros(filtros: Exportacao['filtros']): string {
    const partes: string[] = [];

    if (filtros.inicio && filtros.fim) {
        partes.push(
            `de ${formatarData(filtros.inicio)} a ${formatarData(filtros.fim)}`,
        );
    } else if (filtros.inicio) {
        partes.push(`a partir de ${formatarData(filtros.inicio)}`);
    } else if (filtros.fim) {
        partes.push(`até ${formatarData(filtros.fim)}`);
    }

    if (filtros.categoria) {
        partes.push(`categoria ${filtros.categoria}`);
    }

    return partes.length ? partes.join(', ') : 'Todos os gastos';
}

const variante = {
    processando: 'secondary',
    concluida: 'default',
    falha: 'destructive',
    expirada: 'outline',
} as const;
</script>

<template>
    <Head title="Exportações" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            title="Exportações"
            description="Arquivos CSV dos seus gastos. Cada arquivo fica disponível por 24 horas."
        />

        <ul
            v-if="exportacoes.data.length"
            class="divide-y rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
            data-test="lista-exportacoes"
        >
            <li
                v-for="exportacao in exportacoes.data"
                :key="exportacao.id"
                class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                :data-status="exportacao.status"
            >
                <div class="min-w-0 space-y-1">
                    <div class="flex items-center gap-2">
                        <Badge
                            :variant="variante[exportacao.status]"
                            data-test="status"
                        >
                            <LoaderCircle
                                v-if="exportacao.status === 'processando'"
                                class="animate-spin"
                            />
                            {{ exportacao.rotulo }}
                        </Badge>
                        <span class="text-sm text-muted-foreground">
                            {{ formatarDataHora(exportacao.pedida_em) }}
                        </span>
                    </div>
                    <p class="text-sm" data-test="filtros">
                        {{ descreverFiltros(exportacao.filtros) }}
                        <template v-if="exportacao.linhas !== null">
                            ·
                            {{
                                exportacao.linhas === 1
                                    ? '1 gasto'
                                    : `${exportacao.linhas} gastos`
                            }}
                        </template>
                    </p>
                    <p
                        v-if="exportacao.disponivel && exportacao.expira_em"
                        class="text-sm text-muted-foreground"
                    >
                        Disponível até
                        {{ formatarDataHora(exportacao.expira_em) }}
                    </p>
                    <p
                        v-else-if="exportacao.status === 'falha'"
                        class="text-sm text-destructive"
                    >
                        Não foi possível gerar o arquivo. Peça uma nova
                        exportação.
                    </p>
                </div>
                <Button
                    v-if="exportacao.disponivel"
                    variant="outline"
                    size="sm"
                    as-child
                >
                    <a
                        :href="ExportacaoController.download.url(exportacao.id)"
                        data-test="baixar"
                    >
                        <Download />
                        Baixar CSV
                    </a>
                </Button>
            </li>
        </ul>

        <div v-else class="space-y-2 text-sm text-muted-foreground">
            <p>Você ainda não exportou seus gastos.</p>
            <p>
                Use o botão <strong>Exportar CSV</strong> na
                <Link
                    :href="GastoController.index()"
                    class="underline underline-offset-4"
                    >lista de gastos</Link
                >.
            </p>
        </div>

        <Paginacao :pagina="exportacoes" />
    </div>
</template>
