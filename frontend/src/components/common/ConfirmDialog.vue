<script setup lang="ts">
withDefaults(
    defineProps<{
        modelValue: boolean;
        title?: string;
        message: string;
        confirmText?: string;
        cancelText?: string;
        confirmColor?: string;
        loading?: boolean;
    }>(),
    {
        title: 'Confirm Action',
        confirmText: 'Confirm',
        cancelText: 'Cancel',
        confirmColor: 'error',
        loading: false,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: boolean];
    confirm: [];
}>();
</script>

<template>
    <v-dialog
        :model-value="modelValue"
        max-width="440"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <v-card>
            <v-card-title class="d-flex align-center ga-2 pt-5 px-6">
                <v-icon icon="mdi-alert-circle-outline" :color="confirmColor" size="22" />
                <span class="text-h6 font-weight-bold">{{ title }}</span>
            </v-card-title>
            <v-card-text class="px-6 pt-2 pb-4 text-body-2 text-medium-emphasis">
                {{ message }}
            </v-card-text>
            <v-card-actions class="px-6 pb-5 pt-0 justify-end ga-2">
                <v-btn variant="text" :disabled="loading" @click="emit('update:modelValue', false)">
                    {{ cancelText }}
                </v-btn>
                <v-btn :color="confirmColor" variant="flat" :loading="loading" @click="emit('confirm')">
                    {{ confirmText }}
                </v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>
</template>
