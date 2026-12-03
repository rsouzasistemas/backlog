<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import Sortable from 'sortablejs';
import CardController from '@/actions/App/Http/Controllers/CardController';
import BoardCard from '@/components/board/BoardCard.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { BoardCard as BoardCardType, BoardColumn } from '@/types/board';

const props = defineProps<{
    column: BoardColumn;
}>();

const emit = defineEmits<{
    select: [card: BoardCardType];
    move: [
        payload: {
            cardId: number;
            fromColumnId: number;
            toColumnId: number;
            position: number;
        },
    ];
}>();

const listEl = ref<HTMLElement | null>(null);
const showComposer = ref(false);
let sortable: Sortable | null = null;

function initSortable(): void {
    if (!listEl.value) {
        return;
    }

    sortable?.destroy();
    sortable = Sortable.create(listEl.value, {
        group: 'board-cards',
        animation: 150,
        draggable: '[data-card-id]',
        ghostClass: 'opacity-40',
        onEnd(event) {
            const cardId = Number(event.item.dataset.cardId);
            const toColumnId = Number(event.to.dataset.columnId);
            const fromColumnId = Number(event.from.dataset.columnId);
            const position = event.newIndex ?? 0;

            if (!cardId || !toColumnId) {
                return;
            }

            if (
                fromColumnId === toColumnId &&
                event.oldIndex === event.newIndex
            ) {
                return;
            }

            emit('move', {
                cardId,
                fromColumnId,
                toColumnId,
                position,
            });
        },
    });
}

onMounted(async () => {
    await nextTick();
    initSortable();
});

watch(
    () => props.column.cards.map((card) => card.id).join(','),
    async () => {
        await nextTick();
        initSortable();
    },
);

onBeforeUnmount(() => {
    sortable?.destroy();
});
</script>

<template>
    <section
        class="flex w-72 shrink-0 flex-col rounded-xl border border-border/70 bg-muted/30"
    >
        <header
            class="flex items-center justify-between gap-2 border-b border-border/60 px-3 py-2.5"
        >
            <h2 class="text-sm font-semibold text-foreground">
                {{ column.name }}
            </h2>
            <span class="text-xs text-muted-foreground">
                {{ column.cards.length }}
            </span>
        </header>

        <div
            ref="listEl"
            class="flex min-h-24 flex-1 flex-col gap-2 p-2"
            :data-column-id="column.id"
        >
            <div
                v-for="card in column.cards"
                :key="card.id"
                :data-card-id="card.id"
            >
                <BoardCard
                    :card="card"
                    @select="emit('select', card)"
                />
            </div>
        </div>

        <div class="border-t border-border/60 p-2">
            <Button
                v-if="!showComposer"
                type="button"
                variant="ghost"
                size="sm"
                class="w-full justify-start"
                @click="showComposer = true"
            >
                <Plus class="size-4" />
                Adicionar card
            </Button>

            <Form
                v-else
                v-bind="CardController.store.form(column)"
                class="space-y-2"
                v-slot="{ errors, processing }"
                @success="showComposer = false"
            >
                <Input
                    name="title"
                    placeholder="Título do card"
                    required
                    v-focus
                />
                <InputError :message="errors.title" />
                <div class="flex gap-2">
                    <Button
                        type="submit"
                        size="sm"
                        :disabled="processing"
                    >
                        Adicionar
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        @click="showComposer = false"
                    >
                        Cancelar
                    </Button>
                </div>
            </Form>
        </div>
    </section>
</template>
