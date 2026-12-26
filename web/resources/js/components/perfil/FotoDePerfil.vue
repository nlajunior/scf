<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import InputError from '@/components/InputError.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { useInitials } from '@/composables/useInitials';

const props = defineProps<{
    nome: string;
    avatar: string | null;
}>();

const { getInitials } = useInitials();

const campo = ref<HTMLInputElement | null>(null);
// Pré-visualização da foto escolhida, antes de enviar.
const previa = ref<string | null>(null);

function liberarPrevia(): void {
    if (previa.value) {
        URL.revokeObjectURL(previa.value);
    }

    previa.value = null;
}

function escolher(evento: Event): void {
    liberarPrevia();
    const arquivo = (evento.target as HTMLInputElement).files?.[0];

    if (arquivo) {
        previa.value = URL.createObjectURL(arquivo);
    }
}

function cancelar(): void {
    liberarPrevia();

    if (campo.value) {
        campo.value.value = '';
    }
}

onBeforeUnmount(liberarPrevia);

// Depois de remover a foto, o endereço nulo volta como prop e a tela mostra
// as iniciais. Depois de enviar, o endereço novo traz a versão do arquivo.
const imagem = () => previa.value ?? props.avatar;
</script>

<template>
    <section class="space-y-4" data-test="foto-de-perfil">
        <div class="flex flex-wrap items-center gap-4">
            <Avatar class="size-20 overflow-hidden rounded-full">
                <AvatarImage
                    v-if="imagem()"
                    :src="imagem()!"
                    :alt="
                        previa
                            ? 'Pré-visualização da nova foto'
                            : `Foto de ${nome}`
                    "
                    class="object-cover"
                    data-test="imagem-da-foto"
                />
                <AvatarFallback
                    class="rounded-full text-xl text-black dark:text-white"
                >
                    {{ getInitials(nome) }}
                </AvatarFallback>
            </Avatar>

            <div class="flex flex-wrap gap-2">
                <Form
                    v-bind="ProfileController.atualizarAvatar.form()"
                    :options="{ preserveScroll: true }"
                    class="flex flex-wrap gap-2"
                    @success="cancelar"
                    v-slot="{ errors, processing, clearErrors }"
                >
                    <input
                        id="avatar"
                        ref="campo"
                        type="file"
                        name="avatar"
                        accept="image/jpeg,image/png,image/webp"
                        class="sr-only"
                        aria-describedby="avatar-ajuda"
                        @change="escolher"
                    />
                    <template v-if="previa">
                        <Button
                            type="submit"
                            :disabled="processing"
                            data-test="salvar-foto"
                        >
                            Salvar foto
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            :disabled="processing"
                            data-test="cancelar-foto"
                            @click="
                                cancelar();
                                clearErrors();
                            "
                        >
                            Cancelar
                        </Button>
                    </template>
                    <Button
                        v-else
                        type="button"
                        variant="outline"
                        data-test="escolher-foto"
                        @click="campo?.click()"
                    >
                        {{ avatar ? 'Trocar foto' : 'Escolher foto' }}
                    </Button>
                    <InputError class="basis-full" :message="errors.avatar" />
                </Form>

                <Form
                    v-if="avatar && !previa"
                    v-bind="ProfileController.removerAvatar.form()"
                    :options="{ preserveScroll: true }"
                    v-slot="{ processing }"
                >
                    <Button
                        type="submit"
                        variant="ghost"
                        :disabled="processing"
                        data-test="remover-foto"
                    >
                        Remover foto
                    </Button>
                </Form>
            </div>
        </div>

        <p id="avatar-ajuda" class="text-sm text-muted-foreground">
            JPG, PNG ou WebP, até 2 MB. A foto é recortada em formato quadrado.
        </p>
    </section>
</template>
