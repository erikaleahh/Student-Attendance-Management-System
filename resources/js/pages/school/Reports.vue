<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';
import { useDisplay } from 'vuetify';
import SchoolLayout from '@/layouts/SchoolLayout.vue';

const { mdAndUp } = useDisplay();

const props = defineProps<{
    rows: {
        id: number;
        student_number: string;
        name: string;
        present: number;
        absent: number;
        late: number;
        excused: number;
        total: number;
        rate: number;
    }[];
    sections: { id: number; section_name: string }[];
    subjects: { id: number; subject_name: string }[];
    filters: {
        section_id: number | null;
        subject_id: number | null;
        from: string | null;
        to: string | null;
    };
}>();

const f = reactive({ ...props.filters });

const params = () => {
    const p: Record<string, string> = {};
    Object.entries(f).forEach(([k, v]) => {
        if (v !== null && v !== '' && v !== undefined) {
            p[k] = String(v);
        }
    });
    return p;
};

const apply = () =>
    router.get('/school/reports', params(), {
        preserveState: true,
        preserveScroll: true,
    });

// Filters apply automatically whenever one changes
watch(f, apply, { deep: true });

const reset = () => {
    f.section_id = null;
    f.subject_id = null;
    f.from = null;
    f.to = null;
};

const exportCsv = () => {
    window.location.href =
        '/school/reports/export?' + new URLSearchParams(params()).toString();
};

const print = () => window.print();

const rateColor = (r: number) =>
    r >= 90 ? 'success' : r >= 75 ? 'warning' : 'error';
</script>

<template>
    <Head title="Reports" />
    <SchoolLayout>
        <h1 class="text-h5 d-print-none mb-4">Attendance Report</h1>

        <v-card class="d-print-none mb-6">
            <v-card-text>
                <v-row>
                    <v-col cols="12" md="3">
                        <v-select
                            v-model="f.section_id"
                            :items="sections"
                            item-title="section_name"
                            item-value="id"
                            label="Section"
                            clearable
                        />
                    </v-col>
                    <v-col cols="12" md="3">
                        <v-select
                            v-model="f.subject_id"
                            :items="subjects"
                            item-title="subject_name"
                            item-value="id"
                            label="Subject"
                            clearable
                        />
                    </v-col>
                    <v-col cols="6" md="2">
                        <v-text-field
                            v-model="f.from"
                            type="date"
                            label="From"
                        />
                    </v-col>
                    <v-col cols="6" md="2">
                        <v-text-field v-model="f.to" type="date" label="To" />
                    </v-col>
                    <v-col cols="12" md="2" class="d-flex ga-2">
                        <v-btn color="primary" @click="apply">Apply</v-btn>
                        <v-btn variant="tonal" @click="reset">Reset</v-btn>
                    </v-col>
                </v-row>
                <div class="d-flex ga-2 flex-wrap">
                    <v-btn
                        prepend-icon="mdi-file-delimited"
                        variant="tonal"
                        @click="exportCsv"
                    >
                        Export CSV
                    </v-btn>
                    <v-btn
                        prepend-icon="mdi-printer"
                        variant="tonal"
                        @click="print"
                    >
                        Print
                    </v-btn>
                </div>
            </v-card-text>
        </v-card>

        <v-card v-if="mdAndUp">
            <v-table density="comfortable">
                <thead>
                    <tr>
                        <th>Student no.</th>
                        <th>Name</th>
                        <th>Present</th>
                        <th>Absent</th>
                        <th>Late</th>
                        <th>Excused</th>
                        <th>Total</th>
                        <th>Rate</th>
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
                        <td>
                            <v-chip :color="rateColor(r.rate)" size="small"
                                >{{ r.rate }}%</v-chip
                            >
                        </td>
                    </tr>
                    <tr v-if="!rows.length">
                        <td
                            colspan="8"
                            class="text-medium-emphasis pa-6 text-center"
                        >
                            No attendance records match these filters.
                        </td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <div v-else class="d-flex flex-column ga-2">
            <v-card v-for="r in rows" :key="r.id" variant="elevated">
                <v-card-text class="py-3">
                    <div
                        class="d-flex align-start justify-space-between ga-2 mb-2"
                    >
                        <div class="min-w-0">
                            <div
                                class="text-subtitle-2 font-weight-medium text-truncate"
                            >
                                {{ r.name }}
                            </div>
                            <div class="text-caption text-medium-emphasis">
                                {{ r.student_number }}
                            </div>
                        </div>
                        <v-chip :color="rateColor(r.rate)" size="small"
                            >{{ r.rate }}%</v-chip
                        >
                    </div>
                    <div class="d-flex ga-2 text-caption flex-wrap">
                        <v-chip size="x-small" color="success" variant="tonal"
                            >Present: {{ r.present }}</v-chip
                        >
                        <v-chip size="x-small" color="error" variant="tonal"
                            >Absent: {{ r.absent }}</v-chip
                        >
                        <v-chip size="x-small" color="warning" variant="tonal"
                            >Late: {{ r.late }}</v-chip
                        >
                        <v-chip size="x-small" color="info" variant="tonal"
                            >Excused: {{ r.excused }}</v-chip
                        >
                        <v-chip size="x-small" variant="tonal"
                            >Total: {{ r.total }}</v-chip
                        >
                    </div>
                </v-card-text>
            </v-card>
            <v-card v-if="!rows.length">
                <v-card-text class="text-medium-emphasis pa-6 text-center">
                    No attendance records match these filters.
                </v-card-text>
            </v-card>
        </div>
    </SchoolLayout>
</template>
