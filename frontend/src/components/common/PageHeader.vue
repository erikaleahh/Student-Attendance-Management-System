<script setup lang="ts">
defineProps<{
    title: string;
    subtitle?: string;
    icon?: string;
}>();
</script>

<template>
    <div class="d-flex flex-wrap align-center justify-space-between ga-4 mb-6">
        <div class="d-flex align-center ga-3">
            <v-avatar v-if="icon" color="secondary" variant="tonal" size="42" rounded="lg">
                <v-icon :icon="icon" size="22" />
            </v-avatar>
            <div>
                <h1 class="text-h5 font-weight-bold text-slate-900" style="line-height: 1.25">
                    {{ title }}
                </h1>
                <p v-if="subtitle" class="text-body-2 text-medium-emphasis mt-1 mb-0">
                    {{ subtitle }}
                </p>
            </div>
        </div>
        <div v-if="$slots.actions" class="d-flex flex-wrap align-center ga-2">
            <slot name="actions" />
        </div>
    </div>
</template>
