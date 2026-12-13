<script setup lang="ts">
import { GraduationCap } from '@lucide/vue';
import { onMounted, reactive, ref } from 'vue';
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
    section_id: '' as string | number,
    email: '',
});

const processing = ref(false);
const errorMessage = ref('');
const successMessage = ref('');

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
        form.section_id = '';
        form.email = '';
    } catch (err) {
        errorMessage.value = firstError(err, 'Registration failed.');
    } finally {
        processing.value = false;
    }
};
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-[#081528] p-4 sm:p-6">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl sm:p-8">
            <div class="mb-5 flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#0f2544] text-white">
                    <GraduationCap class="h-5 w-5" />
                </div>
                <div>
                    <h1 class="text-lg font-bold text-slate-900">Create an account</h1>
                    <p class="text-xs text-slate-500">Register as a student or teacher</p>
                </div>
            </div>

            <div
                v-if="successMessage"
                class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-sm text-emerald-800"
            >
                {{ successMessage }}
            </div>

            <div
                v-if="errorMessage"
                class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"
            >
                {{ errorMessage }}
            </div>

            <form @submit.prevent="submit" class="flex flex-col gap-3.5">
                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        :class="
                            form.role === 'student'
                                ? 'bg-[#1d63dc] text-white'
                                : 'border border-slate-300 bg-white text-slate-700'
                        "
                        class="rounded-lg py-2 text-sm font-medium"
                        @click="form.role = 'student'"
                    >
                        Student
                    </button>
                    <button
                        type="button"
                        :class="
                            form.role === 'teacher'
                                ? 'bg-[#1d63dc] text-white'
                                : 'border border-slate-300 bg-white text-slate-700'
                        "
                        class="rounded-lg py-2 text-sm font-medium"
                        @click="form.role = 'teacher'"
                    >
                        Teacher
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <input
                        v-model="form.first_name"
                        type="text"
                        required
                        placeholder="First name"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-[#1d63dc] focus:outline-none"
                    />
                    <input
                        v-model="form.last_name"
                        type="text"
                        required
                        placeholder="Last name"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-[#1d63dc] focus:outline-none"
                    />
                </div>

                <template v-if="form.role === 'student'">
                    <div class="grid grid-cols-2 gap-3">
                        <input
                            v-model="form.middle_name"
                            type="text"
                            placeholder="Middle name (opt.)"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-[#1d63dc] focus:outline-none"
                        />
                        <select
                            v-model="form.gender"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-[#1d63dc] focus:outline-none"
                        >
                            <option value="">Gender (opt.)</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <select
                        v-if="sections.length > 0"
                        v-model="form.section_id"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-[#1d63dc] focus:outline-none"
                    >
                        <option value="">Section (assign later)</option>
                        <option v-for="s in sections" :key="s.id" :value="s.id">
                            {{ s.section_name }} ({{ s.year_level }} - {{ s.school_year }})
                        </option>
                    </select>
                </template>

                <input
                    v-model="form.email"
                    type="email"
                    required
                    placeholder="Email address"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-[#1d63dc] focus:outline-none"
                />

                <p class="text-xs text-slate-500">
                    Your numeric password will be auto-generated and emailed once an administrator confirms your account.
                </p>

                <button
                    type="submit"
                    :disabled="processing"
                    class="w-full rounded-lg bg-[#1d63dc] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#1552bd] disabled:opacity-60"
                >
                    {{ processing ? 'Submitting...' : `Register as ${form.role}` }}
                </button>
            </form>

            <div class="mt-4 text-center text-sm text-slate-600">
                Already have an account?
                <router-link to="/" class="font-medium text-[#1d63dc] hover:underline">Log in</router-link>
            </div>
        </div>
    </div>
</template>
