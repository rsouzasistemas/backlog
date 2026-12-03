<script setup lang="ts">
import { computed } from 'vue';
import type { CardActivity } from '@/types/board';

const props = defineProps<{
    activities: CardActivity[];
}>();

const labels: Record<string, string> = {
    'card.created': 'criou o card',
    'card.updated': 'editou o card',
    'card.moved': 'moveu o card',
    'card.archived': 'arquivou o card',
    'card.unarchived': 'restaurou o card',
    'card.deleted': 'apagou o card',
};

const items = computed(() =>
    props.activities.map((activity) => {
        const properties = activity.properties ?? {};
        let detail = '';

        if (
            activity.action === 'card.moved' &&
            typeof properties.from_column_name === 'string' &&
            typeof properties.to_column_name === 'string'
        ) {
            detail = `${properties.from_column_name} → ${properties.to_column_name}`;
        }

        return {
            id: activity.id,
            user: activity.user.name,
            label: labels[activity.action] ?? activity.action,
            detail,
            when: activity.created_at
                ? new Date(activity.created_at).toLocaleString('pt-BR')
                : '',
        };
    }),
);
</script>

<template>
    <div class="space-y-3">
        <p
            v-if="items.length === 0"
            class="text-sm text-muted-foreground"
        >
            Nenhuma atividade ainda.
        </p>
        <div
            v-for="item in items"
            :key="item.id"
            class="border-l-2 border-border pl-3"
        >
            <p class="text-sm text-foreground">
                <span class="font-medium">{{ item.user }}</span>
                {{ item.label }}
            </p>
            <p
                v-if="item.detail"
                class="text-xs text-muted-foreground"
            >
                {{ item.detail }}
            </p>
            <p class="text-xs text-muted-foreground">
                {{ item.when }}
            </p>
        </div>
    </div>
</template>
