<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { Paginado } from '@/types';

defineProps<{
    pagina: Paginado<unknown>;
}>();
</script>

<template>
    <nav
        v-if="pagina.last_page > 1"
        class="flex items-center justify-between gap-2"
        aria-label="Paginação"
    >
        <Button
            variant="outline"
            size="sm"
            :disabled="!pagina.prev_page_url"
            as-child
        >
            <Link
                v-if="pagina.prev_page_url"
                :href="pagina.prev_page_url"
                preserve-scroll
                data-test="pagina-anterior"
            >
                <ChevronLeft />
                Anterior
            </Link>
            <span v-else><ChevronLeft />Anterior</span>
        </Button>

        <span class="text-sm text-muted-foreground">
            Página {{ pagina.current_page }} de {{ pagina.last_page }}
        </span>

        <Button
            variant="outline"
            size="sm"
            :disabled="!pagina.next_page_url"
            as-child
        >
            <Link
                v-if="pagina.next_page_url"
                :href="pagina.next_page_url"
                preserve-scroll
                data-test="proxima-pagina"
            >
                Próxima
                <ChevronRight />
            </Link>
            <span v-else>Próxima<ChevronRight /></span>
        </Button>
    </nav>
</template>
