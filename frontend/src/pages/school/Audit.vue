<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useDisplay } from 'vuetify';
import EmptyState from '@/components/common/EmptyState.vue';
import PageHeader from '@/components/common/PageHeader.vue';
import StatusChip from '@/components/common/StatusChip.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { api } from '@/lib/api';

const { mdAndUp } = useDisplay();

interface AuditRow {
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
}

const logs = ref<AuditRow[]>([]);
const loading = ref(true);

onMounted(async () => {
    try {
        const data = await api.get<{ logs: AuditRow[] }>('/school/audit');
        logs.value = data.logs;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <SchoolLayout>
        <PageHeader
            title="Audit Log"
            subtitle="Complete history of attendance edits, actors, and reasons."
            icon="mdi-history"
        />

        <v-progress-linear v-if="loading" indeterminate color="primary" class="mb-4 rounded" />

        <v-card v-if="mdAndUp">
            <v-table density="comfortable">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>By</th>
                        <th>Action</th>
                        <th>Student</th>
                        <th>Subject</th>
                        <th>Class date</th>
                        <th>Change</th>
                        <th>Reason</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="l in logs" :key="l.id">
                        <td class="text-no-wrap tabular-nums">{{ l.when }}</td>
                        <td>{{ l.who ?? 'System' }}</td>
                        <td>{{ l.action }}</td>
                        <td class="font-weight-medium">{{ l.student }}</td>
                        <td>{{ l.subject }}</td>
                        <td class="text-no-wrap tabular-nums">{{ l.date }}</td>
                        <td class="text-no-wrap">
                            <StatusChip v-if="l.old_status" :status="l.old_status" size="x-small" class="mr-1" />
                            <v-icon v-if="l.old_status" icon="mdi-arrow-right" size="14" class="mx-1 text-medium-emphasis" />
                            <StatusChip :status="l.new_status" size="x-small" />
                        </td>
                        <td>{{ l.reason || '—' }}</td>
                    </tr>
                    <tr v-if="!loading && !logs.length">
                        <td colspan="8" class="pa-0">
                            <EmptyState
                                icon="mdi-history"
                                title="No changes logged yet"
                                description="Attendance edits and reason-required updates will appear here."
                            />
                        </td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <div v-else class="d-flex flex-column ga-2">
            <v-card v-for="l in logs" :key="l.id">
                <v-card-text class="py-3">
                    <div class="d-flex align-start justify-space-between ga-2 mb-1">
                        <div class="min-w-0">
                            <div class="text-subtitle-2 font-weight-medium text-truncate">{{ l.student }}</div>
                            <div class="text-caption text-medium-emphasis text-truncate">
                                {{ l.subject }} · {{ l.date }}
                            </div>
                        </div>
                        <div class="text-no-wrap d-flex align-center">
                            <StatusChip v-if="l.old_status" :status="l.old_status" size="x-small" />
                            <v-icon v-if="l.old_status" icon="mdi-arrow-right" size="12" class="mx-1 text-medium-emphasis" />
                            <StatusChip :status="l.new_status" size="x-small" />
                        </div>
                    </div>
                    <div v-if="l.reason" class="text-body-2 mt-1">{{ l.reason }}</div>
                    <div class="text-caption text-medium-emphasis mt-1">
                        {{ l.action }} by {{ l.who ?? 'System' }} · {{ l.when }}
                    </div>
                </v-card-text>
            </v-card>
            <v-card v-if="!loading && !logs.length">
                <EmptyState
                    icon="mdi-history"
                    title="No changes logged yet"
                    description="Attendance edits and reason-required updates will appear here."
                />
            </v-card>
        </div>
    </SchoolLayout>
</template>
