<script setup lang="ts">
import { computed } from 'vue';
import type { AttendanceStatus } from '@/types/sams';

const props = defineProps<{
    status: AttendanceStatus | string;
    size?: 'x-small' | 'small' | 'default';
}>();

const config = computed(() => {
    switch (String(props.status ?? '').toLowerCase()) {
        case 'present':
            return { color: 'success', icon: 'mdi-check-circle-outline', label: 'Present' };
        case 'absent':
            return { color: 'error', icon: 'mdi-close-circle-outline', label: 'Absent' };
        case 'late':
            return { color: 'warning', icon: 'mdi-clock-alert-outline', label: 'Late' };
        case 'excused':
            return { color: 'info', icon: 'mdi-information-outline', label: 'Excused' };
        default:
            return { color: 'default', icon: 'mdi-help-circle-outline', label: props.status || 'Unknown' };
    }
});
</script>

<template>
    <v-chip
        :color="config.color"
        :size="size ?? 'small'"
        variant="tonal"
        :prepend-icon="config.icon"
        class="font-weight-medium"
    >
        {{ config.label }}
    </v-chip>
</template>
