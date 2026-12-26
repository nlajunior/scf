<script setup lang="ts">
import type { ChartData, ChartOptions } from 'chart.js';
import {
    BarController,
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    LinearScale,
    Tooltip,
} from 'chart.js';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Bar } from 'vue-chartjs';
import { formatarData, formatarMes, formatarMoeda } from '@/lib/formatacao';

// Só o que o gráfico de barras usa (ADR 0002, seção 2.4).
ChartJS.register(
    BarController,
    BarElement,
    CategoryScale,
    LinearScale,
    Tooltip,
);

type Dia = { data: string; total: string };

const props = defineProps<{
    dias: Dia[];
    mes: string;
    total: string;
}>();

// Cores do tema, lidas das variáveis do CSS e relidas quando o tema muda.
const cores = ref({ barra: '', texto: '', grade: '' });

function lerCores(): void {
    const estilo = getComputedStyle(document.documentElement);
    cores.value = {
        barra: estilo.getPropertyValue('--chart-2').trim(),
        texto: estilo.getPropertyValue('--muted-foreground').trim(),
        grade: estilo.getPropertyValue('--border').trim(),
    };
}

let observador: MutationObserver | null = null;

onMounted(() => {
    lerCores();
    observador = new MutationObserver(lerCores);
    observador.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class'],
    });
});

onBeforeUnmount(() => observador?.disconnect());

const reaisInteiros = new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
    maximumFractionDigits: 0,
});

// O valor só vira número para definir a altura da barra; rótulos e dicas
// usam o texto decimal do servidor (RNF08).
const dados = computed<ChartData<'bar'>>(() => ({
    labels: props.dias.map((dia) => String(Number(dia.data.slice(8, 10)))),
    datasets: [
        {
            data: props.dias.map((dia) => Number(dia.total)),
            backgroundColor: cores.value.barra,
            borderRadius: 3,
            maxBarThickness: 24,
        },
    ],
}));

const opcoes = computed<ChartOptions<'bar'>>(() => ({
    responsive: true,
    maintainAspectRatio: false,
    animation: false,
    // Tocar em qualquer ponto da coluna mostra o dia, sem precisar acertar
    // a barra, que é fina em telas de 360 px.
    interaction: { mode: 'index', intersect: false },
    plugins: {
        tooltip: {
            displayColors: false,
            callbacks: {
                title: (itens) =>
                    formatarData(props.dias[itens[0].dataIndex].data),
                label: (item) =>
                    formatarMoeda(props.dias[item.dataIndex].total),
            },
        },
    },
    scales: {
        x: {
            grid: { display: false },
            ticks: {
                color: cores.value.texto,
                autoSkip: true,
                maxRotation: 0,
                font: { size: 11 },
            },
        },
        y: {
            beginAtZero: true,
            grid: { color: cores.value.grade },
            border: { display: false },
            ticks: {
                color: cores.value.texto,
                maxTicksLimit: 5,
                font: { size: 11 },
                callback: (valor) => reaisInteiros.format(Number(valor)),
            },
        },
    },
}));

const diasComGastos = computed(() =>
    props.dias.filter((dia) => dia.total !== '0.00'),
);

// Resumo para leitores de tela (RNF11).
const descricao = computed(() => {
    const mes = formatarMes(props.mes);

    if (diasComGastos.value.length === 0) {
        return `Gráfico de barras dos gastos de ${mes}: nenhum gasto no mês.`;
    }

    const maior = diasComGastos.value.reduce((a, b) =>
        Number(b.total) > Number(a.total) ? b : a,
    );

    return `Gráfico de barras com o total gasto em cada dia de ${mes}. Total do mês: ${formatarMoeda(props.total)}. Gastos em ${diasComGastos.value.length} dias; o maior foi em ${formatarData(maior.data)}, ${formatarMoeda(maior.total)}.`;
});
</script>

<template>
    <figure class="w-full" data-test="grafico-gastos">
        <div class="relative h-56 w-full sm:h-64">
            <Bar
                v-if="cores.barra"
                :data="dados"
                :options="opcoes"
                role="img"
                :aria-label="descricao"
            />
        </div>

        <table class="sr-only" data-test="tabela-grafico">
            <caption>
                {{ descricao }}
            </caption>
            <thead>
                <tr>
                    <th scope="col">Dia</th>
                    <th scope="col">Total</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="dia in diasComGastos" :key="dia.data">
                    <td>{{ formatarData(dia.data) }}</td>
                    <td>{{ formatarMoeda(dia.total) }}</td>
                </tr>
            </tbody>
        </table>
    </figure>
</template>
