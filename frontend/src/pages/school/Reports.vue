<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue';
import { useDisplay } from 'vuetify';
import PageHeader from '@/components/common/PageHeader.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { api, apiUrl, getToken } from '@/lib/api';

const { mdAndUp } = useDisplay();

type ReportRow = {
    id: number;
    student_number: string;
    name: string;
    present: number;
    absent: number;
    late: number;
    excused: number;
    total: number;
    rate: number;
};

const rows = ref<ReportRow[]>([]);
const sections = ref<{ id: number; section_name: string }[]>([]);
const subjects = ref<{ id: number; subject_name: string }[]>([]);
const ready = ref(false);

const f = reactive({
    section_id: null as number | null,
    subject_id: null as number | null,
    from: '' as string,
    to: '' as string,
});

const params = () => {
    const p: Record<string, string> = {};
    Object.entries(f).forEach(([k, v]) => {
        if (v !== null && v !== '' && v !== undefined) {
            p[k] = String(v);
        }
    });
    return p;
};

const apply = async () => {
    const qs = new URLSearchParams(params()).toString();
    const data = await api.get<{
        rows: ReportRow[];
        sections: { id: number; section_name: string }[];
        subjects: { id: number; subject_name: string }[];
    }>(`/school/reports${qs ? `?${qs}` : ''}`);
    rows.value = data.rows;
    sections.value = data.sections;
    subjects.value = data.subjects;
};

onMounted(async () => {
    await apply();
    ready.value = true;
});

watch(f, () => {
    if (ready.value) apply();
}, { deep: true });

const reset = () => {
    f.section_id = null;
    f.subject_id = null;
    f.from = '';
    f.to = '';
};

const exportCsv = async () => {
    const qs = new URLSearchParams(params()).toString();
    const token = getToken();
    const res = await fetch(apiUrl(`/school/reports/export${qs ? `?${qs}` : ''}`), {
        headers: token ? { Authorization: `Bearer ${token}` } : {},
    });
    if (!res.ok) return;
    const blob = await res.blob();
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `attendance-report-${new Date().toISOString().slice(0, 10)}.csv`;
    a.click();
    URL.revokeObjectURL(url);
};

const print = () => window.print();
const rateColor = (r: number) => (r >= 90 ? 'success' : r >= 75 ? 'warning' : 'error');
</script>

<template>
    <SchoolLayout>
        <PageHeader
            title="Attendance Report"
            subtitle="Filter, review, and export attendance summaries."
            icon="mdi-chart-box-outline"
            class="d-print-none"
        />

        <v-card class="mb-6 d-print-none">
            <v-card-text>
                <v-row>
                    <v-col cols="12" md="3">
                        <v-select v-model="f.section_id" :items="sections" item-title="section_name" item-value="id" label="Section" clearable />
                    </v-col>
                    <v-col cols="12" md="3">
                        <v-select v-model="f.subject_id" :items="subjects" item-title="subject_name" item-value="id" label="Subject" clearable />
                    </v-col>
                    <v-col cols="6" md="2">
                        <v-text-field v-model="f.from" type="date" label="From" />
                    </v-col>
                    <v-col cols="6" md="2">
                        <v-text-field v-model="f.to" type="date" label="To" />
                    </v-col>
                    <v-col cols="12" md="2" class="d-flex ga-2">
                        <v-btn color="primary" @click="apply">Apply</v-btn>
                        <v-btn variant="tonal" @click="reset">Reset</v-btn>
                    </v-col>
                </v-row>
                <div class="d-flex flex-wrap ga-2">
                    <v-btn prepend-icon="mdi-file-delimited" variant="tonal" @click="exportCsv">Export CSV</v-btn>
                    <v-btn prepend-icon="mdi-printer" variant="tonal" @click="print">Print</v-btn>
                </div>
            </v-card-text>
        </v-card>

        <v-card v-if="mdAndUp">
            <v-table density="comfortable">
                <thead>
                    <tr>
                        <th>Student no.</th><th>Name</th><th>Present</th><th>Absent</th>
                        <th>Late</th><th>Excused</th><th>Total</th><th>Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="r in rows" :key="r.id">
                        <td>{{ r.student_number }}</td>
                        <td>{{ r.name }}</td>
                        <td>{{ r.present }}</td>
                        <td>{{ r.absent }}</td>
                        <td>{{ r.late }}</td>
                        <td>{{ r.excused }}</td>
                        <td>{{ r.total }}</td>
                        <td><v-chip :color="rateColor(r.rate)" size="small">{{ r.rate }}%</v-chip></td>
                    </tr>
                    <tr v-if="!rows.length">
                        <td colspan="8" class="text-center text-medium-emphasis pa-6">No attendance records match these filters.</td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <div v-else class="d-flex flex-column ga-2">
            <v-card v-for="r in rows" :key="r.id">
                <v-card-text class="py-3">
                    <div class="d-flex align-start justify-space-between ga-2 mb-2">
                        <div class="min-w-0">
                            <div class="text-subtitle-2 font-weight-medium text-truncate">{{ r.name }}</div>
                            <div class="text-caption text-medium-emphasis">{{ r.student_number }}</div>
                        </div>
                        <v-chip :color="rateColor(r.rate)" size="small">{{ r.rate }}%</v-chip>
                    </div>
                    <div class="d-flex flex-wrap ga-2 text-caption">
                        <v-chip size="x-small" color="success" variant="tonal">Present: {{ r.present }}</v-chip>
                        <v-chip size="x-small" color="error" variant="tonal">Absent: {{ r.absent }}</v-chip>
                        <v-chip size="x-small" color="warning" variant="tonal">Late: {{ r.late }}</v-chip>
                        <v-chip size="x-small" color="info" variant="tonal">Excused: {{ r.excused }}</v-chip>
                        <v-chip size="x-small" variant="tonal">Total: {{ r.total }}</v-chip>
                    </div>
                </v-card-text>
            </v-card>
            <v-card v-if="!rows.length">
                <v-card-text class="text-center text-medium-emphasis pa-6">No attendance records match these filters.</v-card-text>
            </v-card>
        </div>
    </SchoolLayout>
</template>
