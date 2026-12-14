<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useDisplay } from 'vuetify';
import EmptyState from '@/components/common/EmptyState.vue';
import PageHeader from '@/components/common/PageHeader.vue';
import StatusChip from '@/components/common/StatusChip.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { api } from '@/lib/api';

const { mdAndUp } = useDisplay();

const loaded = ref(false);
const linked = ref(false);
const student = ref<string | null>(null);
const section = ref<string | null>(null);
const summary = ref<Record<string, number>>({});
const classes = ref<{
    id: number;
    subject: string;
    code: string;
    teacher: string;
    day: string;
    time: string;
    room: string | null;
    present: number;
    absent: number;
    late: number;
    excused: number;
}[]>([]);
const records = ref<{ id: number; date: string; subject: string; status: string }[]>([]);

onMounted(async () => {
    const data = await api.get<any>('/my-attendance');
    linked.value = data.linked;
    student.value = data.student;
    section.value = data.section;
    summary.value = data.summary ?? {};
    classes.value = data.classes ?? [];
    records.value = data.records ?? [];
    loaded.value = true;
});

const statuses = ['Present', 'Absent', 'Late', 'Excused'];
const color = (s: string) =>
    ({ Present: 'success', Absent: 'error', Late: 'warning', Excused: 'info' })[s] ?? 'default';
</script>

<template>
    <SchoolLayout>
        <PageHeader
            :title="student ? `My Attendance (${student})` : 'My Attendance'"
            :subtitle="section ? `Section: ${section}` : 'View your attendance summary, classes, and recent records.'"
            icon="mdi-clipboard-check-outline"
        />

        <v-progress-linear v-if="!loaded" indeterminate color="primary" class="mb-4 rounded" />

        <v-alert
            v-if="loaded && !linked"
            type="warning"
            text="Your account is not linked to a student record yet. Please contact the admin."
        />

        <template v-else-if="loaded">
            <v-row dense class="mb-2">
                <v-col v-for="s in statuses" :key="s" cols="6" md="3">
                    <v-card>
                        <v-card-text class="pa-3 pa-md-4">
                            <div class="text-caption text-md-body-2 text-medium-emphasis">{{ s }}</div>
                            <div class="text-h5 text-md-h4 font-weight-medium mt-1">{{ summary[s] ?? 0 }}</div>
                        </v-card-text>
                    </v-card>
                </v-col>
            </v-row>

            <h2 class="text-h6 mt-4 mb-2">My Classes</h2>
            <v-card v-if="mdAndUp" class="mb-6">
                <v-table density="comfortable">
                    <thead>
                        <tr>
                            <th>Subject</th><th>Teacher</th><th>Day</th><th>Time</th><th>Room</th>
                            <th>Present</th><th>Absent</th><th>Late</th><th>Excused</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="c in classes" :key="c.id">
                            <td>{{ c.subject }} <span class="text-medium-emphasis">({{ c.code }})</span></td>
                            <td>{{ c.teacher }}</td>
                            <td>{{ c.day }}</td>
                            <td>{{ c.time }}</td>
                            <td>{{ c.room }}</td>
                            <td>{{ c.present }}</td>
                            <td>{{ c.absent }}</td>
                            <td>{{ c.late }}</td>
                            <td>{{ c.excused }}</td>
                        </tr>
                        <tr v-if="!classes.length">
                            <td colspan="9" class="text-center text-medium-emphasis pa-6">No classes are scheduled for your section yet.</td>
                        </tr>
                    </tbody>
                </v-table>
            </v-card>
            <div v-else class="d-flex flex-column ga-2 mb-6">
                <v-card v-for="c in classes" :key="c.id">
                    <v-card-text class="py-3">
                        <div class="text-subtitle-2 font-weight-medium">
                            {{ c.subject }} <span class="text-medium-emphasis">({{ c.code }})</span>
                        </div>
                        <div class="text-body-2 text-medium-emphasis">{{ c.teacher }}</div>
                        <div class="d-flex flex-wrap ga-2 mt-2">
                            <v-chip size="x-small" variant="tonal">{{ c.day }} · {{ c.time }}</v-chip>
                            <v-chip v-if="c.room" size="x-small" variant="tonal">Room {{ c.room }}</v-chip>
                        </div>
                        <div class="d-flex flex-wrap ga-2 mt-2">
                            <v-chip size="x-small" color="success" variant="tonal">Present: {{ c.present }}</v-chip>
                            <v-chip size="x-small" color="error" variant="tonal">Absent: {{ c.absent }}</v-chip>
                            <v-chip size="x-small" color="warning" variant="tonal">Late: {{ c.late }}</v-chip>
                            <v-chip size="x-small" color="info" variant="tonal">Excused: {{ c.excused }}</v-chip>
                        </div>
                    </v-card-text>
                </v-card>
                <v-card v-if="!classes.length">
                    <v-card-text class="text-center text-medium-emphasis pa-6">No classes are scheduled for your section yet.</v-card-text>
                </v-card>
            </div>

            <h2 class="text-h6 mb-2">Attendance History</h2>
            <v-card v-if="mdAndUp">
                <v-table density="comfortable">
                    <thead><tr><th>Date</th><th>Subject</th><th>Status</th></tr></thead>
                    <tbody>
                        <tr v-for="r in records" :key="r.id">
                            <td>{{ r.date }}</td>
                            <td>{{ r.subject }}</td>
                            <td><v-chip :color="color(r.status)" size="small">{{ r.status }}</v-chip></td>
                        </tr>
                        <tr v-if="!records.length">
                            <td colspan="3" class="text-center text-medium-emphasis pa-6">No attendance records yet.</td>
                        </tr>
                    </tbody>
                </v-table>
            </v-card>
            <div v-else class="d-flex flex-column ga-2">
                <v-card v-for="r in records" :key="r.id">
                    <v-card-text class="py-3 d-flex align-center justify-space-between ga-2">
                        <div class="min-w-0">
                            <div class="text-subtitle-2 font-weight-medium text-truncate">{{ r.subject }}</div>
                            <div class="text-caption text-medium-emphasis">{{ r.date }}</div>
                        </div>
                        <v-chip :color="color(r.status)" size="small">{{ r.status }}</v-chip>
                    </v-card-text>
                </v-card>
                <v-card v-if="!records.length">
                    <v-card-text class="text-center text-medium-emphasis pa-6">No attendance records yet.</v-card-text>
                </v-card>
            </div>
        </template>
    </SchoolLayout>
</template>
