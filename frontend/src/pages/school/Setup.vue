<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { useDisplay } from 'vuetify';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import PageHeader from '@/components/common/PageHeader.vue';
import { useRequiredFields } from '@/composables/useRequiredFields';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { api, firstError } from '@/lib/api';
import { showGenerated } from '@/stores/auth';

const { mdAndUp } = useDisplay();

interface SetupSection {
    id: number;
    section_name: string;
    year_level: string;
    school_year: string;
}

interface SetupTeacher {
    id: number;
    employee_number: string;
    first_name: string;
    last_name: string;
    user?: { email: string };
}

const sections = ref<SetupSection[]>([]);
const teachers = ref<SetupTeacher[]>([]);
const loading = ref(true);
const loadError = ref('');
const actionError = ref('');

const load = async () => {
    loading.value = true;
    loadError.value = '';
    try {
        const data = await api.get<{ sections: SetupSection[]; teachers: SetupTeacher[] }>('/school/setup');
        sections.value = data.sections ?? [];
        teachers.value = data.teachers ?? [];
    } catch (err) {
        loadError.value = firstError(err, 'Failed to load sections and teachers.');
    } finally {
        loading.value = false;
    }
};

onMounted(load);

const sectionForm = reactive({ section_name: '', year_level: '', school_year: '2026-2027' });
const sectionReq = useRequiredFields(sectionForm, {
    section_name: 'Section name',
    year_level: 'Year level',
    school_year: 'School year',
});
const sectionProcessing = ref(false);

const addSection = async () => {
    if (!sectionReq.check()) return;
    actionError.value = '';
    sectionProcessing.value = true;
    try {
        await api.post('/school/setup/sections', sectionForm);
        sectionForm.section_name = '';
        sectionForm.year_level = '';
        sectionForm.school_year = '2026-2027';
        sectionReq.reset();
        await load();
    } catch (err) {
        actionError.value = firstError(err);
    } finally {
        sectionProcessing.value = false;
    }
};

const teacherForm = reactive({ first_name: '', last_name: '', email: '' });
const teacherReq = useRequiredFields(teacherForm, {
    first_name: 'First name',
    last_name: 'Last name',
    email: 'Email',
});
const teacherProcessing = ref(false);

const addTeacher = async () => {
    if (!teacherReq.check()) return;
    actionError.value = '';
    teacherProcessing.value = true;
    try {
        const res = await api.post<{ generated: any }>('/school/setup/teachers', teacherForm);
        showGenerated(res.generated);
        teacherForm.first_name = '';
        teacherForm.last_name = '';
        teacherForm.email = '';
        teacherReq.reset();
        await load();
    } catch (err) {
        actionError.value = firstError(err);
    } finally {
        teacherProcessing.value = false;
    }
};

const confirmDelete = ref(false);
const teacherToDelete = ref<SetupTeacher | null>(null);
const deleting = ref(false);

const promptDeleteTeacher = (t: SetupTeacher) => {
    teacherToDelete.value = t;
    confirmDelete.value = true;
};

const executeDeleteTeacher = async () => {
    if (!teacherToDelete.value) return;
    actionError.value = '';
    deleting.value = true;
    try {
        await api.delete(`/school/setup/teachers/${teacherToDelete.value.id}`);
        confirmDelete.value = false;
        teacherToDelete.value = null;
        await load();
    } catch (err) {
        actionError.value = firstError(err);
    } finally {
        deleting.value = false;
    }
};
</script>

<template>
    <SchoolLayout>
        <PageHeader
            title="Sections & Teachers"
            subtitle="Configure class sections and manage teacher accounts."
            icon="mdi-cog-outline"
        />

        <v-progress-linear v-if="loading" indeterminate color="primary" class="mb-4 rounded" />
        <v-alert v-if="loadError" type="error" class="mb-4" :text="loadError" />
        <v-alert v-if="actionError" type="error" class="mb-4" :text="actionError" closable @click:close="actionError = ''" />

        <v-row>
            <v-col cols="12" lg="6">
                <v-card class="mb-4">
                    <v-card-title class="text-subtitle-1 font-weight-bold px-5 pt-4 pb-3">
                        Add section
                    </v-card-title>
                    <v-divider />
                    <v-card-text class="d-flex flex-column ga-4 pa-5">
                        <v-alert
                            v-if="sectionReq.message.value"
                            type="warning"
                            density="compact"
                            :text="sectionReq.message.value"
                        />
                        <v-text-field
                            v-model="sectionForm.section_name"
                            label="Section name (e.g. Grade 7 - A)"
                            :error-messages="sectionReq.err('section_name')"
                        />
                        <v-text-field
                            v-model="sectionForm.year_level"
                            label="Year level (e.g. Grade 7)"
                            :error-messages="sectionReq.err('year_level')"
                        />
                        <v-text-field
                            v-model="sectionForm.school_year"
                            label="School year"
                            :error-messages="sectionReq.err('school_year')"
                        />
                        <v-btn
                            color="primary"
                            :block="!mdAndUp"
                            :class="{ 'align-self-start mt-1': mdAndUp }"
                            :loading="sectionProcessing"
                            prepend-icon="mdi-plus"
                            @click="addSection"
                        >
                            Add section
                        </v-btn>
                    </v-card-text>
                </v-card>

                <v-card v-if="mdAndUp">
                    <v-table density="comfortable">
                        <thead>
                            <tr>
                                <th>Section</th>
                                <th>Year level</th>
                                <th>School year</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="s in sections" :key="s.id">
                                <td class="font-weight-medium">{{ s.section_name }}</td>
                                <td>{{ s.year_level }}</td>
                                <td class="tabular-nums">{{ s.school_year }}</td>
                            </tr>
                            <tr v-if="!loading && !sections.length">
                                <td colspan="3" class="pa-0">
                                    <EmptyState
                                        icon="mdi-google-classroom"
                                        title="No sections yet"
                                        description="Add a class section above to get started."
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </v-table>
                </v-card>

                <div v-else class="d-flex flex-column ga-2">
                    <v-card v-for="s in sections" :key="s.id">
                        <v-card-text class="py-3">
                            <div class="text-subtitle-1 font-weight-medium">{{ s.section_name }}</div>
                            <div class="text-body-2 text-medium-emphasis">
                                {{ s.year_level }} · {{ s.school_year }}
                            </div>
                        </v-card-text>
                    </v-card>
                    <v-card v-if="!loading && !sections.length">
                        <EmptyState
                            icon="mdi-google-classroom"
                            title="No sections yet"
                            description="Add a class section above to get started."
                        />
                    </v-card>
                </div>
            </v-col>

            <v-col cols="12" lg="6">
                <v-card class="mb-4">
                    <v-card-title class="text-subtitle-1 font-weight-bold text-wrap px-5 pt-4 pb-3">
                        Add teacher (a temporary password is generated)
                    </v-card-title>
                    <v-divider />
                    <v-card-text class="d-flex flex-column ga-4 pa-5">
                        <v-alert
                            v-if="teacherReq.message.value"
                            type="warning"
                            density="compact"
                            :text="teacherReq.message.value"
                        />
                        <v-text-field
                            v-model="teacherForm.first_name"
                            label="First name"
                            :error-messages="teacherReq.err('first_name')"
                        />
                        <v-text-field
                            v-model="teacherForm.last_name"
                            label="Last name"
                            :error-messages="teacherReq.err('last_name')"
                        />
                        <v-text-field
                            v-model="teacherForm.email"
                            label="Email (login)"
                            :error-messages="teacherReq.err('email')"
                        />
                        <v-btn
                            color="primary"
                            :block="!mdAndUp"
                            :class="{ 'align-self-start mt-1': mdAndUp }"
                            :loading="teacherProcessing"
                            prepend-icon="mdi-account-plus-outline"
                            @click="addTeacher"
                        >
                            Add teacher
                        </v-btn>
                    </v-card-text>
                </v-card>

                <v-card v-if="mdAndUp">
                    <v-table density="comfortable">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="t in teachers" :key="t.id">
                                <td class="tabular-nums">{{ t.employee_number }}</td>
                                <td class="font-weight-medium">{{ t.last_name }}, {{ t.first_name }}</td>
                                <td>{{ t.user?.email ?? '—' }}</td>
                                <td class="text-right">
                                    <v-btn
                                        icon="mdi-delete-outline"
                                        size="small"
                                        color="error"
                                        variant="text"
                                        title="Deactivate teacher"
                                        @click="promptDeleteTeacher(t)"
                                    />
                                </td>
                            </tr>
                            <tr v-if="!loading && !teachers.length">
                                <td colspan="4" class="pa-0">
                                    <EmptyState
                                        icon="mdi-human-male-board"
                                        title="No teachers yet"
                                        description="Add a teacher account above to assign schedules."
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </v-table>
                </v-card>

                <div v-else class="d-flex flex-column ga-2">
                    <v-card v-for="t in teachers" :key="t.id">
                        <v-card-text class="pb-2">
                            <div class="d-flex align-start justify-space-between ga-2">
                                <div class="min-w-0">
                                    <div class="text-subtitle-1 font-weight-medium text-truncate">
                                        {{ t.last_name }}, {{ t.first_name }}
                                    </div>
                                    <div class="text-body-2 text-medium-emphasis text-truncate">
                                        {{ t.employee_number }}<span v-if="t.user?.email"> · {{ t.user.email }}</span>
                                    </div>
                                </div>
                                <v-btn
                                    icon="mdi-delete-outline"
                                    size="small"
                                    color="error"
                                    variant="text"
                                    title="Deactivate teacher"
                                    @click="promptDeleteTeacher(t)"
                                />
                            </div>
                        </v-card-text>
                    </v-card>
                    <v-card v-if="!loading && !teachers.length">
                        <EmptyState
                            icon="mdi-human-male-board"
                            title="No teachers yet"
                            description="Add a teacher account above to assign schedules."
                        />
                    </v-card>
                </div>
            </v-col>
        </v-row>

        <ConfirmDialog
            v-model="confirmDelete"
            title="Deactivate Teacher"
            :message="
                teacherToDelete
                    ? `Deactivate teacher ${teacherToDelete.first_name} ${teacherToDelete.last_name}?`
                    : ''
            "
            confirm-text="Deactivate"
            :loading="deleting"
            @confirm="executeDeleteTeacher"
        />
    </SchoolLayout>
</template>
