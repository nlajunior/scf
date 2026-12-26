<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import GastoController from '@/actions/App/Http/Controllers/GastoController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import type { Gasto } from '@/types';

defineProps<{
    gasto: Gasto;
}>();
</script>

<template>
    <Dialog>
        <DialogTrigger as-child>
            <Button
                variant="ghost"
                size="icon"
                :aria-label="`Excluir ${gasto.descricao}`"
                data-test="excluir-gasto"
            >
                <Trash2 class="text-destructive" />
            </Button>
        </DialogTrigger>
        <DialogContent>
            <Form
                v-bind="GastoController.destroy.form(gasto.id)"
                :options="{ preserveScroll: true }"
                class="space-y-6"
                v-slot="{ processing }"
            >
                <DialogHeader class="space-y-3">
                    <DialogTitle
                        >Excluir o gasto {{ gasto.descricao }}?</DialogTitle
                    >
                    <DialogDescription>
                        O gasto será excluído definitivamente e sairá dos
                        totais.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button
                            variant="secondary"
                            data-test="cancelar-exclusao"
                        >
                            Cancelar
                        </Button>
                    </DialogClose>
                    <Button
                        type="submit"
                        variant="destructive"
                        :disabled="processing"
                        data-test="confirmar-exclusao"
                    >
                        Excluir
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
