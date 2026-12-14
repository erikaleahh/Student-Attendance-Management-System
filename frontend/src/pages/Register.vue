<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { api, firstError } from '@/lib/api';

interface SectionOption {
    id: number;
    section_name: string;
    year_level: string;
    school_year: string;
}

const sections = ref<SectionOption[]>([]);
const form = reactive({
    role: 'student' as 'student' | 'teacher',
    first_name: '',
    last_name: '',
    middle_name: '',
    gender: '',
    section_id: null as number | null,
    email: '',
});

const processing = ref(false);
const errorMessage = ref('');
const successMessage = ref('');

const sectionItems = computed(() =>
    sections.value.map((s) => ({
        title: `${s.section_name} (${s.year_level} · ${s.school_year})`,
        value: s.id,
    })),
);

onMounted(async () => {
    try {
        const data = await api.get<{ sections: SectionOption[] }>('/register-options');
        sections.value = data.sections;
    } catch {
        sections.value = [];
    }
});

const submit = async () => {
    errorMessage.value = '';
    successMessage.value = '';
    processing.value = true;
    try {
        const res = await api.post<{ message: string }>('/register', form);
        successMessage.value = res.message;
        form.first_name = '';
        form.last_name = '';
        form.middle_name = '';
        form.gender = '';
        form.section_id = null;
        form.email = '';
    } catch (err) {
        errorMessage.value = firstError(err, 'Registration failed.');
    } finally {
        processing.value = false;
    }
};
</script>

<template>
    <v-app theme="light">
        <v-main
            class="d-flex align-center justify-center pa-4 pa-sm-6"
            style="min-height: 100vh; background-color: #081528"
        >
            <v-card max-width="500" width="100%" rounded="xl" elevation="12" border="0" class="pa-6 pa-sm-8">
                <div class="d-flex align-center ga-3 mb-5">
                    <v-avatar color="secondary" size="42" rounded="lg">
                        <v-icon icon="mdi-school" size="22" color="white" />
                    </v-avatar>
                    <div>
                        <h1 class="text-h6 font-weight-bold text-high-emphasis" style="line-height: 1.2">
                            Create an account
                        </h1>
                        <p class="text-caption text-medium-emphasis mb-0">
                            Register as a student or teacher
                        </p>
                    </div>
                </div>

                <v-alert v-if="successMessage" type="success" class="mb-4" density="compact">
                    {{ successMessage }}
                </v-alert>

                <v-alert v-if="errorMessage" type="error" class="mb-4" density="compact">
                    {{ errorMessage }}
                </v-alert>

                <v-form @submit.prevent="submit" class="d-flex flex-column ga-4">
                    <v-btn-toggle
                        v-model="form.role"
                        mandatory
                        color="primary"
                        variant="outlined"
                        divided
                        style="width: 100%"
                    >
                        <v-btn value="student" class="flex-grow-1" prepend-icon="mdi-account-school-outline">
                            Student
                        </v-btn>
                        <v-btn value="teacher" class="flex-grow-1" prepend-icon="mdi-human-male-board">
                            Teacher
                        </v-btn>
                    </v-btn-toggle>

                    <v-row dense>
                        <v-col cols="12" sm="6">
                            <v-text-field v-model="form.first_name" label="First name" required />
                        </v-col>
                        <v-col cols="12" sm="6">
                            <v-text-field v-model="form.last_name" label="Last name" required />
                        </v-col>
                    </v-row>

                    <v-text-field v-model="form.middle_name" label="Middle name (optional)" />

                    <template v-if="form.role === 'student'">
                        <v-row dense>
                            <v-col cols="12" sm="6">
                                <v-select
                                    v-model="form.gender"
                                    label="Gender"
                                    :items="['Male', 'Female']"
                                    required
                                />
                            </v-col>
                            <v-col cols="12" sm="6">
                                <v-select
                                    v-model="form.section_id"
                                    label="Section"
                                    :items="sectionItems"
                                    required
                                />
                            </v-col>
                        </v-row>
                    </template>

                    <v-text-field
                        v-model="form.email"
                        type="email"
                        label="Email address"
                        prepend-inner-icon="mdi-email-outline"
                        autocomplete="email"
                        required
                    />

                    <v-btn
                        type="submit"
                        color="primary"
                        size="large"
                        block
                        :loading="processing"
                        prepend-icon="mdi-account-plus-outline"
                    >
                        Register
                    </v-btn>

                    <div class="text-center text-body-2 text-medium-emphasis mt-1">
                        Already have an account?
                        <router-link to="/" class="text-primary font-weight-medium text-decoration-none">
                            Log in
                        </router-link>
                    </div>
                </v-form>
            </v-card>
        </v-main>
    </v-app>
</template>
