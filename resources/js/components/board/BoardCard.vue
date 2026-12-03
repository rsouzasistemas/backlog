<script setup lang="ts">
import type { BoardCard } from '@/types/board';

defineProps<{
    card: BoardCard;
}>();

defineEmits<{
    select: [];
}>();
</script>

<template>
    <button
        type="button"
        class="w-full rounded-lg border border-border/80 bg-background px-3 py-2.5 text-left shadow-xs transition-colors hover:border-border hover:bg-accent/40"
        @click="$emit('select')"
    >
        <p class="text-sm font-medium leading-snug text-foreground">
            {{ card.title }}
        </p>
        <p
            v-if="card.description"
            class="mt-1 line-clamp-2 text-xs text-muted-foreground"
        >
            {{ card.description }}
        </p>
    </button>
</template>
