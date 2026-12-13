<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import SchoolLayout from '@/layouts/SchoolLayout.vue';

defineProps<{ counts: Record<string, number> }>();
</script>

<template>
    <Head title="Dashboard" />
    <SchoolLayout>
        <h1 class="text-h5 mb-4">Dashboard</h1>
        <v-row dense>
            <v-col v-for="(value, label) in counts" :key="label" cols="6" sm="6" md="4">
                <v-card class="h-100">
                    <v-card-text class="pa-3 pa-md-4">
                        <div class="text-caption text-md-body-2 text-medium-emphasis text-truncate">{{ label }}</div>
                        <div class="text-h5 text-md-h4 font-weight-medium mt-1">{{ value }}</div>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>
    </SchoolLayout>
</template>