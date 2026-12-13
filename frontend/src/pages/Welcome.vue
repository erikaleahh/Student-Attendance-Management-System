<script setup lang="ts">
import { Eye, EyeOff, GraduationCap, Lock, LogIn, Mail } from '@lucide/vue';
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { firstError } from '@/lib/api';
import { authState, loginUser } from '@/stores/auth';

const router = useRouter();
const form = reactive({
    email: '',
    password: '',
});
const showPassword = ref(false);
const processing = ref(false);
const errorMessage = ref('');

const goDashboard = () => {
    router.push(authState.user?.role === 'student' ? '/my-attendance' : '/school');
};

const submit = async () => {
    errorMessage.value = '';
    processing.value = true;
    try {
        const user = await loginUser(form.email, form.password);
        if (user.must_change_password) {
            router.push('/change-password');
        } else {
            router.push(user.role === 'student' ? '/my-attendance' : '/school');
        }
    } catch (err) {
        errorMessage.value = firstError(err, 'Invalid credentials.');
    } finally {
        processing.value = false;
    }
};
</script>

<template>
    <div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#081528] p-4 sm:p-6">
        <div class="pointer-events-none absolute -top-28 -left-28 h-80 w-80 rounded-full bg-[#13294b]/60" />
        <div class="pointer-events-none absolute -right-24 -bottom-24 h-72 w-72 rounded-full bg-[#13294b]/50" />

        <main class="relative z-10 grid w-full max-w-4xl overflow-hidden rounded-2xl bg-white shadow-2xl md:grid-cols-2">
            <div class="flex flex-col justify-center p-6 sm:p-10">
                <div class="mb-6 flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#0f2544] text-white">
                        <GraduationCap class="h-6 w-6" />
                    </div>
                    <div>
                        <div class="text-xl font-bold tracking-tight text-[#0f2544]">SAMS</div>
                        <div class="text-xs leading-tight text-slate-500">
                            Student Attendance<br />Management System
                        </div>
                    </div>
                </div>

                <div class="mb-6 h-px bg-slate-200" />

                <div v-if="authState.user" class="space-y-4">
                    <div>
                        <h1 class="text-xl font-bold text-slate-900">Welcome back, {{ authState.user.name }}</h1>
                        <p class="mt-1 text-sm text-slate-500">
                            You are already signed in. Continue to your dashboard to manage or view attendance.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="w-full rounded-lg bg-[#1d63dc] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#1552bd]"
                        @click="goDashboard"
                    >
                        Go to Dashboard
                    </button>
                </div>

                <template v-else>
                    <div class="mb-5">
                        <h1 class="text-xl font-bold text-slate-900">Let's get started</h1>
                        <p class="mt-1 text-sm text-slate-500">Access your account to manage attendance and more.</p>
                    </div>

                    <div
                        v-if="errorMessage"
                        class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"
                    >
                        {{ errorMessage }}
                    </div>

                    <form @submit.prevent="submit" class="flex flex-col gap-4">
                        <div class="relative">
                            <Mail class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input
                                v-model="form.email"
                                type="email"
                                required
                                autocomplete="email"
                                placeholder="Email address"
                                class="w-full rounded-lg border border-slate-300 py-2.5 pr-3 pl-9 text-sm text-slate-900 focus:border-[#1d63dc] focus:outline-none"
                            />
                        </div>

                        <div class="relative">
                            <Lock class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                autocomplete="current-password"
                                placeholder="Password"
                                class="w-full rounded-lg border border-slate-300 py-2.5 pr-10 pl-9 text-sm text-slate-900 focus:border-[#1d63dc] focus:outline-none"
                            />
                            <button
                                type="button"
                                class="absolute top-1/2 right-3 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                                @click="showPassword = !showPassword"
                            >
                                <EyeOff v-if="showPassword" class="h-4 w-4" />
                                <Eye v-else class="h-4 w-4" />
                            </button>
                        </div>

                        <button
                            type="submit"
                            :disabled="processing"
                            class="mt-1 flex w-full items-center justify-center gap-2 rounded-lg bg-[#1d63dc] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#1552bd] disabled:opacity-60"
                        >
                            <LogIn class="h-4 w-4" />
                            {{ processing ? 'Logging in...' : 'Log in' }}
                        </button>

                        <div class="relative my-1 flex items-center justify-center">
                            <div class="h-px w-full bg-slate-200" />
                            <span class="bg-white px-3 text-xs text-slate-400">or</span>
                            <div class="h-px w-full bg-slate-200" />
                        </div>

                        <div class="text-center text-sm text-slate-600">
                            Don't have an account?
                            <router-link to="/register" class="font-medium text-[#1d63dc] hover:underline">
                                Register
                            </router-link>
                        </div>
                    </form>
                </template>
            </div>

            <div
                class="relative hidden flex-col items-center justify-center overflow-hidden p-10 text-center text-white md:flex"
                style="background: linear-gradient(155deg, #0b1c38 0%, #0f2851 55%, #123b82 100%)"
            >
                <svg
                    viewBox="0 0 400 140"
                    preserveAspectRatio="none"
                    class="pointer-events-none absolute right-0 bottom-0 left-0 h-36 w-full"
                >
                    <path d="M0,95 C110,45 250,125 400,55 L400,140 L0,140 Z" fill="#1d4ed8" fill-opacity="0.45" />
                    <path d="M0,115 C140,70 280,130 400,80 L400,140 L0,140 Z" fill="#2563eb" fill-opacity="0.55" />
                </svg>

                <div class="relative z-10 flex flex-col items-center">
                    <GraduationCap class="mb-3 h-24 w-24 text-white" stroke-width="1.75" />
                    <div class="text-5xl font-extrabold tracking-tight text-white">SAMS</div>
                    <div class="my-4 h-0.5 w-28 bg-blue-400/50" />
                    <div class="max-w-xs text-xs font-semibold tracking-[0.22em] text-blue-100 uppercase">
                        Student Attendance<br />Management System
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
