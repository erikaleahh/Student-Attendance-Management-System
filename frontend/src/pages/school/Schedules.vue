<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { useDisplay } from 'vuetify';
import { useRequiredFields } from '@/composables/useRequiredFields';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import PageHeader from '@/components/common/PageHeader.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { api, firstError } from '@/lib/api';

const { mdAndUp } = useDisplay();

type Schedule = {
    id: number;
    section: string;
    subject: string;
    teacher: string;
    day: string;
    start_time: string;
    end_time: string;
    room: string | null;
};

const schedules = ref<Schedule[]>([]);
const isAdmin = ref(false);
const subjects = ref<{ id: number; subject_name: string }[]>([]);
const teachers = ref<{ id: number; name: string }[]>([]);
const sections = ref<{ id: number; section_name: string }[]>([]);
const deleteError = ref('');

const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

const load = async () => {
    const data = await api.get<any>('/school/schedules');
    schedules.value = data.schedules;
    isAdmin.value = data.isAdmin;
    subjects.value = data.subjects;
    teachers.value = data.teachers;
    sections.value = data.sections;
};

onMounted(load);

const form = reactive({
    subject_id: null as number | null,
    teacher_id: null as number | null,
    section_id: null as number | null,
    day: 'Monday',
    start_time: '08:00',
    end_time: '09:00',
    room: '',
});

const req = useRequiredFields(form, {
    subject_id: 'Subject',
    teacher_id: 'Teacher',
    section_id: 'Section',
    day: 'Day',
    start_time: 'Start time',
    end_time: 'End time',
});
const processing = ref(false);

const add = async () => {
    if (!req.check()) return;
    deleteError.value = '';
    processing.value = true;
    try {
        await api.post('/school/schedules', form);
        req.reset();
        await load();
    } catch (err) {
        deleteError.value = firstError(err);
    } finally {
        processing.value = false;
    }
};

const dialog = ref(false);
const editingId = ref<number | null>(null);
const editForm = reactive({ day: 'Monday', start_time: '08:00', end_time: '09:00', room: '' });
const editReq = useRequiredFields(editForm, {
    day: 'Day',
    start_time: 'Start time',
    end_time: 'End time',
});
const editProcessing = ref(false);

const edit = (s: Schedule) => {
    editingId.value = s.id;
    editForm.day = s.day;
    editForm.start_time = s.start_time;
    editForm.end_time = s.end_time;
    editForm.room = s.room ?? '';
    editReq.reset();
    dialog.value = true;
};

const saveEdit = async () => {
    if (!editReq.check()) return;
    deleteError.value = '';
    editProcessing.value = true;
    try {
        await api.put(`/school/schedules/${editingId.value}`, editForm);
        dialog.value = false;
        editReq.reset();
        await load();
    } catch (err) {
        deleteError.value = firstError(err);
    } finally {
        editProcessing.value = false;
    }
};

const confirmDelete = ref(false);
const scheduleToDeleteId = ref<number | null>(null);
const deleting = ref(false);

const remove = (id: number) => {
    scheduleToDeleteId.value = id;
    confirmDelete.value = true;
};

const executeDelete = async () => {
    if (scheduleToDeleteId.value === null) return;
    deleteError.value = '';
    deleting.value = true;
    try {
        await api.delete(`/school/schedules/${scheduleToDeleteId.value}`);
        confirmDelete.value = false;
        scheduleToDeleteId.value = null;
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
            :title="isAdmin ? 'Class Schedules' : 'My Schedules'"
            subtitle="View and manage class meeting days, times, and rooms."
            icon="mdi-calendar-clock-outline"
        />

        <v-card v-if="isAdmin" class="mb-6">
            <v-card-title>Add schedule</v-card-title>
            <v-card-text>
                <v-alert v-if="req.message.value" type="warning" density="compact" class="mb-3" :text="req.message.value" />
                <v-row>
                    <v-col cols="12" md="4">
                        <v-select v-model="form.subject_id" :items="subjects" item-title="subject_name" item-value="id" label="Subject" :error-messages="req.err('subject_id')" />
                    </v-col>
                    <v-col cols="12" md="4">
                        <v-select v-model="form.teacher_id" :items="teachers" item-title="name" item-value="id" label="Teacher" :error-messages="req.err('teacher_id')" />
                    </v-col>
                    <v-col cols="12" md="4">
                        <v-select v-model="form.section_id" :items="sections" item-title="section_name" item-value="id" label="Section" :error-messages="req.err('section_id')" />
                    </v-col>
                    <v-col cols="12" md="3">
                        <v-select v-model="form.day" :items="days" label="Day" :error-messages="req.err('day')" />
                    </v-col>
                    <v-col cols="6" md="2">
                        <v-text-field v-model="form.start_time" type="time" label="Start" :error-messages="req.err('start_time')" />
                    </v-col>
                    <v-col cols="6" md="2">
                        <v-text-field v-model="form.end_time" type="time" label="End" :error-messages="req.err('end_time')" />
                    </v-col>
                    <v-col cols="12" md="3">
                        <v-text-field v-model="form.room" label="Room (optional)" />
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
                    <tr><th>Section</th><th>Subject</th><th>Teacher</th><th>Day</th><th>Time</th><th>Room</th><th></th></tr>
                </thead>
                <tbody>
                    <tr v-for="s in schedules" :key="s.id">
                        <td>{{ s.section }}</td>
                        <td>{{ s.subject }}</td>
                        <td>{{ s.teacher }}</td>
                        <td>{{ s.day }}</td>
                        <td>{{ s.start_time }} - {{ s.end_time }}</td>
                        <td>{{ s.room }}</td>
                        <td class="text-right text-no-wrap">
                            <v-btn icon="mdi-pencil" size="small" variant="text" @click="edit(s)" />
                            <v-btn v-if="isAdmin" icon="mdi-delete" size="small" variant="text" color="error" @click="remove(s.id)" />
                        </td>
                    </tr>
                    <tr v-if="!schedules.length">
                        <td colspan="7" class="text-center text-medium-emphasis pa-6">No schedules yet.</td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <div v-else class="d-flex flex-column ga-3">
            <v-card v-for="s in schedules" :key="s.id">
                <v-card-text class="pb-2">
                    <div class="text-subtitle-1 font-weight-medium">{{ s.subject }}</div>
                    <div class="text-body-2 text-medium-emphasis">{{ s.section }} · {{ s.teacher }}</div>
                    <div class="d-flex flex-wrap ga-2 mt-2">
                        <v-chip size="small" variant="tonal">{{ s.day }}</v-chip>
                        <v-chip size="small" variant="tonal">{{ s.start_time }} - {{ s.end_time }}</v-chip>
                        <v-chip v-if="s.room" size="small" variant="tonal">Room {{ s.room }}</v-chip>
                    </div>
                </v-card-text>
                <v-card-actions class="px-4 pb-3 pt-0">
                    <v-spacer />
                    <v-btn size="small" variant="text" prepend-icon="mdi-pencil" @click="edit(s)">Edit</v-btn>
                    <v-btn v-if="isAdmin" size="small" variant="text" color="error" icon="mdi-delete" @click="remove(s.id)" />
                </v-card-actions>
            </v-card>
            <v-card v-if="!schedules.length">
                <v-card-text class="text-center text-medium-emphasis pa-6">No schedules yet.</v-card-text>
            </v-card>
        </div>

        <v-dialog v-model="dialog" max-width="480">
            <v-card title="Edit schedule">
                <v-card-text>
                    <v-alert v-if="editReq.message.value" type="warning" density="compact" class="mb-3" :text="editReq.message.value" />
                    <v-select v-model="editForm.day" :items="days" label="Day" :error-messages="editReq.err('day')" />
                    <v-row>
                        <v-col cols="6">
                            <v-text-field v-model="editForm.start_time" type="time" label="Start" :error-messages="editReq.err('start_time')" />
                        </v-col>
                        <v-col cols="6">
                            <v-text-field v-model="editForm.end_time" type="time" label="End" :error-messages="editReq.err('end_time')" />
                        </v-col>
                    </v-row>
                    <v-text-field v-model="editForm.room" label="Room (optional)" />
                </v-card-text>
                <v-card-actions>
                    <v-spacer />
                    <v-btn @click="dialog = false">Cancel</v-btn>
                    <v-btn color="primary" :loading="editProcessing" @click="saveEdit">Save</v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
        <ConfirmDialog
            v-model="confirmDelete"
            title="Delete Schedule"
            message="Are you sure you want to delete this class schedule?"
            confirm-text="Delete"
            :loading="deleting"
            @confirm="executeDelete"
        />
    </SchoolLayout>
</template>
