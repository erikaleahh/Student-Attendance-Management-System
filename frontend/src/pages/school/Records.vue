<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useDisplay } from 'vuetify';
import PageHeader from '@/components/common/PageHeader.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { api } from '@/lib/api';

const { mdAndUp } = useDisplay();

type RecordRow = {
    id: number;
    date: string;
    student: string;
    subject: string;
    status: string;
    edited: boolean;
    edited_by: string | null;
    edited_at: string | null;
};

const records = ref<RecordRow[]>([]);

onMounted(async () => {
    const data = await api.get<{ records: RecordRow[] }>('/school/records');
    records.value = data.records;
});

const color = (status: string) =>
    ({ Present: 'success', Absent: 'error', Late: 'warning', Excused: 'info' })[status] ?? 'default';
</script>

<template>
    <SchoolLayout>
        <PageHeader
            title="Attendance Records"
            subtitle="Latest 200 recorded attendance entries."
            icon="mdi-table"
        />

        <v-card v-if="mdAndUp">
            <v-table density="comfortable">
                <thead>
                    <tr><th>Date</th><th>Student</th><th>Subject</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    <tr v-for="r in records" :key="r.id">
                        <td>{{ r.date }}</td>
                        <td>{{ r.student }}</td>
                        <td>{{ r.subject }}</td>
                        <td><v-chip :color="color(r.status)" size="small">{{ r.status }}</v-chip></td>
                        <td>
                            <v-tooltip v-if="r.edited" location="top">
                                <template #activator="{ props }">
                                    <v-chip v-bind="props" size="x-small" color="warning" variant="tonal" prepend-icon="mdi-pencil">
                                        Edited
                                    </v-chip>
                                </template>
                                Edited by {{ r.edited_by }} on {{ r.edited_at }}
                            </v-tooltip>
                        </td>
                    </tr>
                    <tr v-if="!records.length">
                        <td colspan="5" class="text-center text-medium-emphasis pa-6">No attendance records yet.</td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <div v-else class="d-flex flex-column ga-2">
            <v-card v-for="r in records" :key="r.id">
                <v-card-text class="py-3">
                    <div class="d-flex align-start justify-space-between ga-2">
                        <div class="min-w-0">
                            <div class="text-subtitle-2 font-weight-medium text-truncate">{{ r.student }}</div>
                            <div class="text-body-2 text-medium-emphasis text-truncate">{{ r.subject }} · {{ r.date }}</div>
                        </div>
                        <v-chip :color="color(r.status)" size="small">{{ r.status }}</v-chip>
                    </div>
                    <div v-if="r.edited" class="text-caption text-warning mt-2">
                        Edited by {{ r.edited_by }} on {{ r.edited_at }}
                    </div>
                </v-card-text>
            </v-card>
            <v-card v-if="!records.length">
                <v-card-text class="text-center text-medium-emphasis pa-6">No attendance records yet.</v-card-text>
            </v-card>
        </div>
    </SchoolLayout>
</template>
