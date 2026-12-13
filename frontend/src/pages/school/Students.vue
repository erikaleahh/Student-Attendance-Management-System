<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { useDisplay } from 'vuetify';
import { useRequiredFields } from '@/composables/useRequiredFields';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { api, firstError } from '@/lib/api';
import { authState, showGenerated } from '@/stores/auth';

const { mdAndUp } = useDisplay();
const isAdmin = computed(() => authState.user?.role === 'admin');

const students = ref<any[]>([]);
const sections = ref<{ id: number; section_name: string }[]>([]);
const alertError = ref('');
const processing = ref(false);

const load = async () => {
    const data = await api.get<{ students: any[]; sections: { id: number; section_name: string }[] }>('/school/students');
    students.value = data.students;
    sections.value = data.sections;
};

onMounted(load);

const form = reactive({
    first_name: '',
    last_name: '',
    gender: 'Male',
    section_id: null as number | null,
    email: '',
});

const req = useRequiredFields(form, {
    first_name: 'First name',
    last_name: 'Last name',
    section_id: 'Section',
});

const add = async () => {
    if (!req.check()) return;
    alertError.value = '';
    processing.value = true;
    try {
        const res = await api.post<{ generated: any }>('/school/students', form);
        showGenerated(res.generated);
        form.first_name = '';
        form.last_name = '';
        form.gender = 'Male';
        form.section_id = null;
        form.email = '';
        req.reset();
        await load();
    } catch (err) {
        alertError.value = firstError(err);
    } finally {
        processing.value = false;
    }
};

const remove = async (id: number) => {
    if (!confirm('Deactivate this student?')) return;
    alertError.value = '';
    try {
        await api.delete(`/school/students/${id}`);
        await load();
    } catch (err) {
        alertError.value = firstError(err);
    }
};

const createLogin = async (id: number) => {
    const email = prompt('Student login email:');
    if (!email) return;
    alertError.value = '';
    try {
        const res = await api.post<{ generated: any }>(`/school/students/${id}/login`, { email });
        showGenerated(res.generated);
        await load();
    } catch (err) {
        alertError.value = firstError(err);
    }
};

const updateSection = async (id: number, section_id: number | null) => {
    alertError.value = '';
    try {
        await api.put(`/school/students/${id}/section`, { section_id });
        await load();
    } catch (err) {
        alertError.value = firstError(err);
    }
};
</script>

<template>
    <SchoolLayout>
        <h1 class="text-h5 mb-4">Students</h1>

        <v-card v-if="isAdmin" class="mb-6">
            <v-alert v-if="req.message.value" type="warning" class="mb-4" :text="req.message.value" />
            <v-card-title>Add student</v-card-title>
            <v-card-text>
                <v-row>
                    <v-col cols="12" md="3">
                        <v-text-field v-model="form.first_name" label="First name" :error-messages="req.err('first_name')" />
                    </v-col>
                    <v-col cols="12" md="3">
                        <v-text-field v-model="form.last_name" label="Last name" :error-messages="req.err('last_name')" />
                    </v-col>
                    <v-col cols="12" md="3">
                        <v-select v-model="form.gender" :items="['Male', 'Female', 'Other']" label="Gender" />
                    </v-col>
                    <v-col cols="12" md="4">
                        <v-select
                            v-model="form.section_id"
                            :items="sections"
                            item-title="section_name"
                            item-value="id"
                            label="Section"
                            :error-messages="req.err('section_id')"
                        />
                    </v-col>
                    <v-col cols="12" md="6">
                        <v-text-field v-model="form.email" label="Login email (optional, a temporary password is generated)" />
                    </v-col>
                    <v-col cols="12" md="2" class="d-flex align-center">
                        <v-btn color="primary" :block="!mdAndUp" :loading="processing" @click="add">Add</v-btn>
                    </v-col>
                </v-row>
            </v-card-text>
        </v-card>

        <v-alert v-if="alertError" type="error" class="mb-4" :text="alertError" />

        <v-card v-if="mdAndUp">
            <v-table density="comfortable">
                <thead>
                    <tr><th>Student no.</th><th>Name</th><th>Gender</th><th>Section</th><th>Login</th><th></th></tr>
                </thead>
                <tbody>
                    <tr v-for="s in students" :key="s.id">
                        <td>{{ s.student_number }}</td>
                        <td>{{ s.last_name }}, {{ s.first_name }}</td>
                        <td>{{ s.gender }}</td>
                        <td style="width: 220px">
                            <v-select
                                v-if="isAdmin"
                                :model-value="s.section_id"
                                :items="sections"
                                item-title="section_name"
                                item-value="id"
                                placeholder="Select section"
                                density="compact"
                                hide-details
                                clearable
                                @update:model-value="(v: number | null) => updateSection(s.id, v)"
                            />
                            <span v-else>{{ s.section?.section_name ?? '—' }}</span>
                        </td>
                        <td>
                            <v-icon v-if="s.user_id" color="success" icon="mdi-check-circle" />
                            <span v-else class="text-medium-emphasis">none</span>
                        </td>
                        <td class="text-right text-no-wrap">
                            <template v-if="isAdmin">
                                <v-btn v-if="!s.user_id" icon="mdi-key" size="small" variant="text" title="Create login" @click="createLogin(s.id)" />
                                <v-btn icon="mdi-delete" size="small" variant="text" color="error" @click="remove(s.id)" />
                            </template>
                        </td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <div v-else class="d-flex flex-column ga-3">
            <v-card v-for="s in students" :key="s.id" variant="elevated">
                <v-card-text class="pb-2">
                    <div class="d-flex align-start justify-space-between ga-2">
                        <div class="min-w-0">
                            <div class="text-subtitle-1 font-weight-medium text-truncate">{{ s.last_name }}, {{ s.first_name }}</div>
                            <div class="text-body-2 text-medium-emphasis">
                                {{ s.student_number }}<span v-if="s.gender"> · {{ s.gender }}</span>
                            </div>
                        </div>
                        <v-chip size="small" :color="s.user_id ? 'success' : undefined" variant="tonal">
                            {{ s.user_id ? 'Login active' : 'No login' }}
                        </v-chip>
                    </div>
                    <div class="mt-3">
                        <v-select
                            v-if="isAdmin"
                            :model-value="s.section_id"
                            :items="sections"
                            item-title="section_name"
                            item-value="id"
                            label="Section"
                            placeholder="Select section"
                            density="compact"
                            hide-details
                            clearable
                            @update:model-value="(v: number | null) => updateSection(s.id, v)"
                        />
                        <div v-else class="text-body-2">
                            <span class="text-medium-emphasis">Section:</span> {{ s.section?.section_name ?? '—' }}
                        </div>
                    </div>
                </v-card-text>
                <v-card-actions v-if="isAdmin" class="px-4 pb-3 pt-0">
                    <v-btn v-if="!s.user_id" size="small" variant="tonal" prepend-icon="mdi-key" @click="createLogin(s.id)">Create login</v-btn>
                    <v-spacer />
                    <v-btn size="small" variant="text" color="error" prepend-icon="mdi-delete" @click="remove(s.id)">Deactivate</v-btn>
                </v-card-actions>
            </v-card>
        </div>
    </SchoolLayout>
</template>
