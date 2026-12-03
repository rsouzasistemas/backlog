<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { LayoutGrid, Plus } from '@lucide/vue';
import { ref } from 'vue';
import BoardController from '@/actions/App/Http/Controllers/BoardController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as boardsIndex, show as showBoard } from '@/routes/boards';
import type { BoardSummary } from '@/types/board';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Boards',
                href: boardsIndex(),
            },
        ],
    },
});

defineProps<{
    boards: BoardSummary[];
}>();

const createOpen = ref(false);
</script>

<template>
    <Head title="Boards" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Boards"
                description="Seus quadros Kanban"
            />

            <Dialog v-model:open="createOpen">
                <DialogTrigger as-child>
                    <Button>
                        <Plus class="size-4" />
                        Novo board
                    </Button>
                </DialogTrigger>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Criar board</DialogTitle>
                        <DialogDescription>
                            Começa com as colunas Backlog, Doing, Review e Done.
                        </DialogDescription>
                    </DialogHeader>

                    <Form
                        v-bind="BoardController.store.form()"
                        class="space-y-4"
                        v-slot="{ errors, processing }"
                        @success="createOpen = false"
                    >
                        <div class="grid gap-2">
                            <Label for="name">Nome</Label>
                            <Input
                                id="name"
                                name="name"
                                required
                                placeholder="Ex.: Produto, Pessoal…"
                                v-focus
                            />
                            <InputError :message="errors.name" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="description">Descrição</Label>
                            <textarea
                                id="description"
                                name="description"
                                rows="3"
                                class="border-input placeholder:text-muted-foreground dark:bg-input/30 flex min-h-20 w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                                placeholder="Opcional"
                            />
                            <InputError :message="errors.description" />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                @click="createOpen = false"
                            >
                                Cancelar
                            </Button>
                            <Button
                                type="submit"
                                :disabled="processing"
                            >
                                Criar
                            </Button>
                        </DialogFooter>
                    </Form>
                </DialogContent>
            </Dialog>
        </div>

        <div
            v-if="boards.length === 0"
            class="flex flex-1 flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-border/80 px-6 py-16 text-center"
        >
            <LayoutGrid class="size-10 text-muted-foreground" />
            <div class="space-y-1">
                <p class="text-base font-medium text-foreground">
                    Nenhum board ainda
                </p>
                <p class="text-sm text-muted-foreground">
                    Crie o primeiro quadro para começar a organizar suas tarefas.
                </p>
            </div>
            <Button @click="createOpen = true">
                <Plus class="size-4" />
                Criar board
            </Button>
        </div>

        <div
            v-else
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
        >
            <Link
                v-for="board in boards"
                :key="board.id"
                :href="showBoard(board)"
                class="group rounded-xl border border-border/70 bg-card p-5 transition-colors hover:border-border hover:bg-accent/30"
            >
                <h2
                    class="text-lg font-semibold text-foreground group-hover:underline"
                >
                    {{ board.name }}
                </h2>
                <p
                    v-if="board.description"
                    class="mt-1 line-clamp-2 text-sm text-muted-foreground"
                >
                    {{ board.description }}
                </p>
                <p class="mt-4 text-xs text-muted-foreground">
                    {{ board.columns_count }} colunas · {{ board.cards_count }}
                    cards
                </p>
            </Link>
        </div>
    </div>
</template>
