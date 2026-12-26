<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Download } from '@lucide/vue';
import { ref } from 'vue';
import ExportacaoController from '@/actions/App/Http/Controllers/ExportacaoController';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import type { FiltrosGastos } from '@/types';

const props = defineProps<{
    filtros: FiltrosGastos;
}>();

const enviando = ref(false);

/**
 * Pede o CSV com os mesmos filtros da listagem (RF15). O arquivo é gerado
 * pela fila; a tela de exportações mostra quando fica pronto.
 */
function exportar() {
    const dados = Object.fromEntries(
        Object.entries({
            inicio: props.filtros.inicio,
            fim: props.filtros.fim,
            categoria: props.filtros.categoria_id,
        }).filter(([, valor]) => valor !== null),
    );

    router.post(ExportacaoController.store.url(), dados, {
        preserveScroll: true,
        onStart: () => (enviando.value = true),
        onFinish: () => (enviando.value = false),
    });
}
</script>

<template>
    <Button
        variant="outline"
        :disabled="enviando"
        data-test="exportar-csv"
        @click="exportar"
    >
        <Spinner v-if="enviando" />
        <Download v-else />
        Exportar CSV
    </Button>
</template>
