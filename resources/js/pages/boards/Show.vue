<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import CardController from '@/actions/App/Http/Controllers/CardController';
import ColumnController from '@/actions/App/Http/Controllers/ColumnController';
import BoardColumn from '@/components/board/BoardColumn.vue';
import CardDrawer from '@/components/board/CardDrawer.vue';
import ColumnDrawer from '@/components/board/ColumnDrawer.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index as boardsIndex, show as showBoard } from '@/routes/boards';
import type {
    BoardCard,
    BoardColumn as BoardColumnType,
    BoardDetail,
    SelectedCard,
} from '@/types/board';

const props = defineProps<{
    board: BoardDetail;
    selectedCard?: SelectedCard | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Boards',
                href: boardsIndex(),
            },
            {
                title: 'Board',
                href: '#',
            },
        ],
    },
});

const drawerOpen = ref(Boolean(props.selectedCard));
const showColumnComposer = ref(false);
const editingColumn = ref<BoardColumnType | null>(null);
const columnDrawerOpen = ref(false);

watch(
    () => props.selectedCard,
    (card) => {
        drawerOpen.value = Boolean(card);
    },
);

const breadcrumbTitle = computed(() => props.board.name);

function openCard(card: BoardCard): void {
    router.get(
        CardController.show.url(card),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            only: ['board', 'selectedCard'],
        },
    );
}

function onDrawerOpenChange(open: boolean): void {
    drawerOpen.value = open;

    if (!open) {
        router.get(
            showBoard.url(props.board.id),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                only: ['board', 'selectedCard'],
            },
        );
    }
}

function openColumnEditor(column: BoardColumnType): void {
    editingColumn.value = column;
    columnDrawerOpen.value = true;
}

function onColumnDrawerOpenChange(open: boolean): void {
    columnDrawerOpen.value = open;

    if (!open) {
        editingColumn.value = null;
    }
}

function moveCard(payload: {
    cardId: number;
    fromColumnId: number;
    toColumnId: number;
    position: number;
}): void {
    router.patch(
        CardController.move.url(payload.cardId),
        {
            board_column_id: payload.toColumnId,
            position: payload.position,
        },
        {
            preserveScroll: true,
        },
    );
}
</script>

<template>
    <Head :title="board.name" />

    <div class="flex flex-col gap-4 p-4">
        <div class="flex shrink-0 flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs text-muted-foreground">Board</p>
                <h1 class="text-2xl font-semibold tracking-tight text-foreground">
                    {{ breadcrumbTitle }}
                </h1>
                <p
                    v-if="board.description"
                    class="mt-1 text-sm text-muted-foreground"
                >
                    {{ board.description }}
                </p>
            </div>
        </div>

        <div
            class="flex items-start gap-3 overflow-x-auto pb-2"
        >
            <BoardColumn
                v-for="column in board.columns"
                :key="column.id"
                :column="column"
                :columns="board.columns"
                @select="openCard"
                @edit="openColumnEditor"
                @move="moveCard"
            />

            <div class="w-72 shrink-0 self-start">
                <Button
                    v-if="!showColumnComposer"
                    type="button"
                    variant="outline"
                    class="w-full justify-start"
                    @click="showColumnComposer = true"
                >
                    <Plus class="size-4" />
                    Nova coluna
                </Button>

                <Form
                    v-else
                    v-bind="ColumnController.store.form(board)"
                    class="space-y-2 rounded-xl border border-border/70 bg-muted/20 p-3"
                    v-slot="{ errors, processing }"
                    @success="showColumnComposer = false"
                >
                    <Input
                        name="name"
                        placeholder="Nome da coluna"
                        required
                        v-focus
                    />
                    <InputError :message="errors.name" />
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
                            @click="showColumnComposer = false"
                        >
                            Cancelar
                        </Button>
                    </div>
                </Form>
            </div>
        </div>
    </div>

    <CardDrawer
        :card="selectedCard ?? null"
        :open="drawerOpen"
        @update:open="onDrawerOpenChange"
    />

    <ColumnDrawer
        :column="editingColumn"
        :open="columnDrawerOpen"
        @update:open="onColumnDrawerOpenChange"
    />
</template>
