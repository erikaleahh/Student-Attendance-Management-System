<script setup lang="ts">
withDefaults(
    defineProps<{
        icon?: string;
        title: string;
        description?: string;
    }>(),
    {
        icon: 'mdi-inbox-outline',
    },
);
</script>

<template>
    <div class="d-flex flex-column align-center justify-center text-center py-10 px-4">
        <v-avatar color="surface-variant" size="56" class="mb-3">
            <v-icon :icon="icon" size="28" color="medium-emphasis" />
        </v-avatar>
        <div class="text-subtitle-1 font-weight-semibold text-high-emphasis">
            {{ title }}
        </div>
        <p v-if="description" class="text-body-2 text-medium-emphasis mt-1 mb-0" style="max-width: 420px">
            {{ description }}
        </p>
        <div v-if="$slots.action" class="mt-4">
            <slot name="action" />
        </div>
    </div>
</template>
