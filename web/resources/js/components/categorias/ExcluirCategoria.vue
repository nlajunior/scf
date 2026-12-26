<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import CategoriaController from '@/actions/App/Http/Controllers/CategoriaController';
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
import type { Categoria } from '@/types';

defineProps<{
    categoria: Categoria;
}>();
</script>

<template>
    <Dialog>
        <DialogTrigger as-child>
            <Button
                variant="ghost"
                size="icon"
                :aria-label="`Excluir ${categoria.nome}`"
                data-test="excluir-categoria"
            >
                <Trash2 class="text-destructive" />
            </Button>
        </DialogTrigger>
        <DialogContent>
            <Form
                v-bind="CategoriaController.destroy.form(categoria.id)"
                :options="{ preserveScroll: true }"
                class="space-y-6"
                v-slot="{ processing }"
            >
                <DialogHeader class="space-y-3">
                    <DialogTitle
                        >Excluir a categoria {{ categoria.nome }}?</DialogTitle
                    >
                    <DialogDescription>
                        A categoria será excluída definitivamente.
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
