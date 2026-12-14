<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { useDisplay } from 'vuetify';
import { useRequiredFields } from '@/composables/useRequiredFields';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import PageHeader from '@/components/common/PageHeader.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { api, firstError } from '@/lib/api';

const { mdAndUp } = useDisplay();

const subjects = ref<{ id: number; subject_code: string; subject_name: string; units: string; schedules_count: number }[]>([]);
const loading = ref(true);
const loadError = ref('');
const deleteError = ref('');
const processing = ref(false);

const load = async () => {
    loading.value = true;
    loadError.value = '';
    try {
        const data = await api.get<{ subjects: any[] }>('/school/subjects');
        subjects.value = data.subjects ?? [];
    } catch (err) {
        loadError.value = firstError(err, 'Failed to load subjects.');
    } finally {
        loading.value = false;
    }
};

onMounted(load);

const form = reactive({ subject_code: '', subject_name: '', units: 3 });
const req = useRequiredFields(form, {
    subject_code: 'Code',
    subject_name: 'Subject name',
    units: 'Units',
});

const add = async () => {
    if (!req.check()) return;
    deleteError.value = '';
    processing.value = true;
    try {
        await api.post('/school/subjects', form);
        form.subject_code = '';
        form.subject_name = '';
        form.units = 3;
        req.reset();
        await load();
    } catch (err) {
        deleteError.value = firstError(err);
    } finally {
        processing.value = false;
    }
};

const confirmDelete = ref(false);
const subjectToDeleteId = ref<number | null>(null);
const deleting = ref(false);

const remove = (id: number) => {
    subjectToDeleteId.value = id;
    confirmDelete.value = true;
};

const executeDelete = async () => {
    if (subjectToDeleteId.value === null) return;
    deleteError.value = '';
    deleting.value = true;
    try {
        await api.delete(`/school/subjects/${subjectToDeleteId.value}`);
        confirmDelete.value = false;
        subjectToDeleteId.value = null;
        await load();
    } catch (err) {
        deleteError.value = firstError(err);
    } finally {
        deleting.value = false;
    }
};
</script>

<template>
    <SchoolLayout>
        <PageHeader
            title="Subjects"
            subtitle="Create and manage academic subjects."
            icon="mdi-book-open-variant-outline"
        />

        <v-progress-linear v-if="loading" indeterminate color="primary" class="mb-4 rounded" />
        <v-alert v-if="loadError" type="error" class="mb-4" :text="loadError" />

        <v-card class="mb-6">
            <v-card-title>Add subject</v-card-title>
            <v-card-text>
                <v-alert v-if="req.message.value" type="warning" density="compact" class="mb-3" :text="req.message.value" />
                <v-row>
                    <v-col cols="12" md="3">
                        <v-text-field v-model="form.subject_code" label="Code" :error-messages="req.err('subject_code')" />
                    </v-col>
                    <v-col cols="12" md="5">
                        <v-text-field v-model="form.subject_name" label="Subject name" :error-messages="req.err('subject_name')" />
                    </v-col>
                    <v-col cols="12" md="2">
                        <v-text-field v-model="form.units" type="number" label="Units" :error-messages="req.err('units')" />
                    </v-col>
                    <v-col cols="12" md="2" class="d-flex align-center">
                        <v-btn color="primary" :block="!mdAndUp" :loading="processing" @click="add">Add</v-btn>
                    </v-col>
                </v-row>
            </v-card-text>
        </v-card>

        <v-alert v-if="deleteError" type="error" class="mb-4" :text="deleteError" />

        <v-card v-if="mdAndUp">
            <v-table density="comfortable">
                <thead>
                    <tr><th>Code</th><th>Name</th><th>Units</th><th>Schedules</th><th></th></tr>
                </thead>
                <tbody>
                    <tr v-for="s in subjects" :key="s.id">
                        <td>{{ s.subject_code }}</td>
                        <td>{{ s.subject_name }}</td>
                        <td>{{ s.units }}</td>
                        <td>{{ s.schedules_count }}</td>
                        <td class="text-right">
                            <v-btn icon="mdi-delete" size="small" variant="text" color="error" @click="remove(s.id)" />
                        </td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <div v-else class="d-flex flex-column ga-2">
            <v-card v-for="s in subjects" :key="s.id">
                <v-card-text class="py-3">
                    <div class="d-flex align-start justify-space-between ga-2">
                        <div class="min-w-0">
                            <div class="text-subtitle-1 font-weight-medium text-truncate">{{ s.subject_name }}</div>
                            <div class="text-body-2 text-medium-emphasis">
                                {{ s.subject_code }} · {{ s.units }} units · {{ s.schedules_count }} schedule(s)
                            </div>
                        </div>
                        <v-btn icon="mdi-delete" size="small" variant="text" color="error" @click="remove(s.id)" />
                    </div>
                </v-card-text>
            </v-card>
        </div>
        <ConfirmDialog
            v-model="confirmDelete"
            title="Delete Subject"
            message="Are you sure you want to delete this subject?"
            confirm-text="Delete"
            :loading="deleting"
            @confirm="executeDelete"
        />
    </SchoolLayout>
</template>
