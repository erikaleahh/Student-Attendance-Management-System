<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { useDisplay } from 'vuetify';
import { useRequiredFields } from '@/composables/useRequiredFields';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import PageHeader from '@/components/common/PageHeader.vue';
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

const confirmDelete = ref(false);
const studentToDeleteId = ref<number | null>(null);
const deleting = ref(false);

const remove = (id: number) => {
    studentToDeleteId.value = id;
    confirmDelete.value = true;
};

const executeDelete = async () => {
    if (studentToDeleteId.value === null) return;
    alertError.value = '';
    deleting.value = true;
    try {
        await api.delete(`/school/students/${studentToDeleteId.value}`);
        confirmDelete.value = false;
        studentToDeleteId.value = null;
        await load();
    } catch (err) {
        alertError.value = firstError(err);
    } finally {
        deleting.value = false;
    }
};

const loginDialog = ref(false);
const loginStudentId = ref<number | null>(null);
const loginEmail = ref('');
const creatingLogin = ref(false);

const createLogin = (id: number) => {
    loginStudentId.value = id;
    loginEmail.value = '';
    loginDialog.value = true;
};

const submitLogin = async () => {
    if (!loginStudentId.value || !loginEmail.value.trim()) return;
    alertError.value = '';
    creatingLogin.value = true;
    try {
        const res = await api.post<{ generated: any }>(`/school/students/${loginStudentId.value}/login`, {
            email: loginEmail.value.trim(),
        });
        loginDialog.value = false;
        showGenerated(res.generated);
        await load();
    } catch (err) {
        alertError.value = firstError(err);
    } finally {
        creatingLogin.value = false;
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
        <PageHeader
            title="Students"
            subtitle="Manage student roster, section assignments, and portal logins."
            icon="mdi-account-school-outline"
        />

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
                    <v-col cols="12" md="3">
                        <v-select
                            v-model="form.section_id"
                            :items="sections"
                            item-title="section_name"
                            item-value="id"
                            label="Section"
                            :error-messages="req.err('section_id')"
                        />
                    </v-col>
                    <v-col cols="12" md="9">
                        <v-text-field v-model="form.email" label="Login email (optional, a temporary password is generated)" />
                    </v-col>
                    <v-col cols="12" md="3" class="d-flex align-center">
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
            <v-card v-for="s in students" :key="s.id">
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
        <ConfirmDialog
            v-model="confirmDelete"
            title="Deactivate Student"
            message="Are you sure you want to deactivate this student?"
            confirm-text="Deactivate"
            :loading="deleting"
            @confirm="executeDelete"
        />

        <v-dialog v-model="loginDialog" max-width="440">
            <v-card>
                <v-card-title class="pt-5 px-6 text-h6 font-weight-bold">Create Student Login</v-card-title>
                <v-card-text class="px-6 pt-2 pb-4">
                    <v-text-field
                        v-model="loginEmail"
                        type="email"
                        label="Student login email"
                        prepend-inner-icon="mdi-email-outline"
                        autofocus
                    />
                </v-card-text>
                <v-card-actions class="px-6 pb-5 pt-0 justify-end ga-2">
                    <v-btn variant="text" :disabled="creatingLogin" @click="loginDialog = false">Cancel</v-btn>
                    <v-btn color="primary" variant="flat" :loading="creatingLogin" @click="submitLogin">
                        Create Login
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </SchoolLayout>
</template>
