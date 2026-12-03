<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import ColumnController from '@/actions/App/Http/Controllers/ColumnController';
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
import type { BoardColumn } from '@/types/board';

const props = defineProps<{
    column: BoardColumn | null;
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
                <SheetTitle>Editar coluna</SheetTitle>
                <SheetDescription>
                    Altere o nome da coluna do quadro.
                </SheetDescription>
            </SheetHeader>

            <div
                v-if="column"
                class="mt-6 space-y-6 px-1"
            >
                <Form
                    v-bind="ColumnController.update.form(column)"
                    class="space-y-4"
                    v-slot="{ errors, processing }"
                    @success="emit('update:open', false)"
                >
                    <div class="grid gap-2">
                        <Label for="column-name">Nome</Label>
                        <Input
                            id="column-name"
                            name="name"
                            :default-value="column.name"
                            required
                            v-focus
                        />
                        <InputError :message="errors.name" />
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
