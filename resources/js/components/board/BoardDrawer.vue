<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import BoardController from '@/actions/App/Http/Controllers/BoardController';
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
import type { BoardSummary } from '@/types/board';

defineProps<{
    board: BoardSummary | null;
    open: boolean;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();
</script>

<template>
    <Sheet
        :open="open"
        @update:open="emit('update:open', $event)"
    >
        <SheetContent
            side="right"
            class="w-full overflow-y-auto sm:max-w-md"
        >
            <SheetHeader>
                <SheetTitle>Editar board</SheetTitle>
                <SheetDescription>
                    Altere o nome e a descrição do quadro.
                </SheetDescription>
            </SheetHeader>

            <div
                v-if="board"
                class="space-y-6"
            >
                <Form
                    v-bind="BoardController.update.form(board)"
                    class="space-y-4"
                    v-slot="{ errors, processing }"
                    @success="emit('update:open', false)"
                >
                    <div class="grid gap-2">
                        <Label for="board-name">Nome</Label>
                        <Input
                            id="board-name"
                            name="name"
                            :default-value="board.name"
                            required
                            v-focus
                        />
                        <InputError :message="errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="board-description">Descrição</Label>
                        <textarea
                            id="board-description"
                            name="description"
                            rows="4"
                            :value="board.description ?? ''"
                            class="border-input placeholder:text-muted-foreground dark:bg-input/30 flex min-h-20 w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                            placeholder="Opcional"
                        />
                        <InputError :message="errors.description" />
                    </div>

                    <div class="flex gap-2">
                        <Button
                            type="submit"
                            :disabled="processing"
                        >
                            Salvar
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            @click="emit('update:open', false)"
                        >
                            Cancelar
                        </Button>
                    </div>
                </Form>
            </div>
        </SheetContent>
    </Sheet>
</template>
