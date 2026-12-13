<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useDisplay } from 'vuetify';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { api } from '@/lib/api';

const { mdAndUp } = useDisplay();

type LogRow = {
    id: number;
    when: string;
    who: string | null;
    action: string;
    student: string;
    subject: string;
    date: string;
    old_status: string | null;
    new_status: string;
    reason: string | null;
};

const logs = ref<LogRow[]>([]);

onMounted(async () => {
    const data = await api.get<{ logs: LogRow[] }>('/school/audit');
    logs.value = data.logs;
});

const color = (s: string) =>
    ({ Present: 'success', Absent: 'error', Late: 'warning', Excused: 'info' })[s] ?? 'default';
</script>

<template>
    <SchoolLayout>
        <h1 class="text-h5 mb-4">Audit Log</h1>

        <v-card v-if="mdAndUp">
            <v-table density="comfortable">
                <thead>
                    <tr>
                        <th>When</th><th>By</th><th>Action</th><th>Student</th>
                        <th>Subject</th><th>Class date</th><th>Change</th><th>Reason</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="l in logs" :key="l.id">
                        <td class="text-no-wrap">{{ l.when }}</td>
                        <td>{{ l.who }}</td>
                        <td>{{ l.action }}</td>
                        <td>{{ l.student }}</td>
                        <td>{{ l.subject }}</td>
                        <td>{{ l.date }}</td>
                        <td class="text-no-wrap">
                            <v-chip v-if="l.old_status" :color="color(l.old_status)" size="x-small" class="mr-1">{{ l.old_status }}</v-chip>
                            <span v-if="l.old_status">→</span>
                            <v-chip :color="color(l.new_status)" size="x-small" class="ml-1">{{ l.new_status }}</v-chip>
                        </td>
                        <td>{{ l.reason }}</td>
                    </tr>
                    <tr v-if="!logs.length">
                        <td colspan="8" class="text-center text-medium-emphasis pa-6">No changes logged yet.</td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <div v-else class="d-flex flex-column ga-2">
            <v-card v-for="l in logs" :key="l.id" variant="elevated">
                <v-card-text class="py-3">
                    <div class="d-flex align-start justify-space-between ga-2 mb-1">
                        <div class="min-w-0">
                            <div class="text-subtitle-2 font-weight-medium text-truncate">{{ l.student }}</div>
                            <div class="text-caption text-medium-emphasis text-truncate">{{ l.subject }} · {{ l.date }}</div>
                        </div>
                        <div class="text-no-wrap">
                            <v-chip v-if="l.old_status" :color="color(l.old_status)" size="x-small" class="mr-1">{{ l.old_status }}</v-chip>
                            <span v-if="l.old_status">→</span>
                            <v-chip :color="color(l.new_status)" size="x-small" class="ml-1">{{ l.new_status }}</v-chip>
                        </div>
                    </div>
                    <div v-if="l.reason" class="text-body-2 mt-1">{{ l.reason }}</div>
                    <div class="text-caption text-medium-emphasis mt-1">
                        {{ l.action }} by {{ l.who ?? 'System' }} · {{ l.when }}
                    </div>
                </v-card-text>
            </v-card>
            <v-card v-if="!logs.length">
                <v-card-text class="text-center text-medium-emphasis pa-6">No changes logged yet.</v-card-text>
            </v-card>
        </div>
    </SchoolLayout>
</template>
