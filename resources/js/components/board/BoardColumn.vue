<script setup lang="ts">
import { Form, router } from '@inertiajs/vue3';
import { EllipsisVertical, Pencil, Plus, Trash2 } from '@lucide/vue';
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import Sortable from 'sortablejs';
import CardController from '@/actions/App/Http/Controllers/CardController';
import ColumnController from '@/actions/App/Http/Controllers/ColumnController';
import BoardCard from '@/components/board/BoardCard.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { confirmColumnDelete } from '@/lib/swal';
import type { BoardCard as BoardCardType, BoardColumn } from '@/types/board';

const props = defineProps<{
    column: BoardColumn;
    columns: BoardColumn[];
}>();

const emit = defineEmits<{
    select: [card: BoardCardType];
    edit: [column: BoardColumn];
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

async function deleteColumn(): Promise<void> {
    const targets = props.columns
        .filter((column) => column.id !== props.column.id)
        .sort((a, b) => a.position - b.position);

    const result = await confirmColumnDelete({
        columnName: props.column.name,
        hasCards: props.column.cards.length > 0,
        targetColumns: targets.map((column) => ({
            id: column.id,
            name: column.name,
        })),
        defaultTargetId: targets[0]?.id ?? null,
    });

    if (!result.confirmed) {
        return;
    }

    router.delete(ColumnController.destroy.url(props.column), {
        data: {
            move_to_column_id: result.moveToColumnId,
        },
        preserveScroll: true,
    });
}
</script>

<template>
    <section
        class="flex h-fit max-h-[calc(100svh-11rem)] w-72 shrink-0 flex-col self-start overflow-hidden rounded-xl border border-border/70 bg-muted/30"
    >
        <header
            class="flex shrink-0 items-center justify-between gap-2 border-b border-border/60 px-3 py-2.5"
        >
            <h2 class="min-w-0 flex-1 truncate text-sm font-semibold text-foreground">
                {{ column.name }}
            </h2>

            <div class="flex shrink-0 items-center gap-1">
                <span class="text-xs text-muted-foreground">
                    {{ column.cards.length }}
                </span>

                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            class="size-7"
                            aria-label="Opções da coluna"
                        >
                            <EllipsisVertical class="size-4" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem @select="emit('edit', column)">
                            <Pencil class="size-4" />
                            Editar
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            variant="destructive"
                            @select="deleteColumn"
                        >
                            <Trash2 class="size-4" />
                            Excluir
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </header>

        <div
            ref="listEl"
            class="flex min-h-0 flex-1 flex-col gap-2 overflow-y-auto overflow-x-hidden overscroll-contain p-2"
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

        <div class="shrink-0 border-t border-border/60 p-2">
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
