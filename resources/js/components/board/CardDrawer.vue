<script setup lang="ts">
import { Form, router } from '@inertiajs/vue3';
import CardController from '@/actions/App/Http/Controllers/CardController';
import ActivityFeed from '@/components/board/ActivityFeed.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { confirmAction } from '@/lib/swal';
import type { SelectedCard } from '@/types/board';

defineProps<{
    card: SelectedCard | null;
    open: boolean;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

async function destroyCard(card: SelectedCard): Promise<void> {
    const confirmed = await confirmAction({
        title: 'Apagar card?',
        text: `O card "${card.title}" será apagado.`,
        confirmText: 'Apagar',
    });

    if (!confirmed) {
        return;
    }

    router.delete(CardController.destroy.url(card), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Sheet
        :open="open"
        @update:open="emit('update:open', $event)"
    >
        <SheetContent
            side="right"
            class="w-full overflow-y-auto sm:max-w-lg"
        >
            <SheetHeader>
                <SheetTitle>Detalhes do card</SheetTitle>
                <SheetDescription>
                    {{ card?.column_name ?? 'Card' }}
                </SheetDescription>
            </SheetHeader>

            <div
                v-if="card"
                class="mt-6 space-y-8 px-1"
            >
                <Form
                    v-bind="CardController.update.form(card)"
                    class="space-y-4"
                    v-slot="{ errors, processing }"
                >
                    <div class="grid gap-2">
                        <Label for="card-title">Título</Label>
                        <Input
                            id="card-title"
                            name="title"
                            :default-value="card.title"
                            required
                        />
                        <InputError :message="errors.title" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="card-description">Descrição</Label>
                        <textarea
                            id="card-description"
                            name="description"
                            rows="6"
                            class="border-input placeholder:text-muted-foreground dark:bg-input/30 flex min-h-24 w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                            :value="card.description ?? ''"
                        />
                        <InputError :message="errors.description" />
                    </div>

                    <Button
                        type="submit"
                        :disabled="processing"
                    >
                        Salvar
                    </Button>
                </Form>

                <div class="flex flex-wrap gap-2">
                    <Form
                        v-bind="CardController.archive.form(card)"
                        v-slot="{ processing }"
                    >
                        <Button
                            type="submit"
                            variant="outline"
                            :disabled="processing"
                        >
                            Arquivar
                        </Button>
                    </Form>

                    <Button
                        type="button"
                        variant="destructive"
                        @click="destroyCard(card)"
                    >
                        Apagar
                    </Button>

                    <Button
                        type="button"
                        variant="ghost"
                        @click="emit('update:open', false)"
                    >
                        Fechar
                    </Button>
                </div>

                <div class="space-y-3">
                    <h3 class="text-sm font-semibold text-foreground">
                        Atividade
                    </h3>
                    <ActivityFeed :activities="card.activities" />
                </div>
            </div>
        </SheetContent>
    </Sheet>
</template>
