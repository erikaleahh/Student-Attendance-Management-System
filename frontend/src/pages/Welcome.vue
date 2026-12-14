<script setup lang="ts">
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
    <v-app theme="light">
        <v-main
            class="d-flex align-center justify-center pa-4 pa-sm-6"
            style="min-height: 100vh; background-color: #081528"
        >
            <v-card max-width="920" width="100%" rounded="xl" elevation="12" border="0" class="overflow-hidden">
                <v-row no-gutters>
                    <v-col cols="12" md="6" class="pa-6 pa-sm-10 d-flex flex-column justify-center bg-surface">
                        <div class="d-flex align-center ga-3 mb-6">
                            <v-avatar color="secondary" size="44" rounded="lg">
                                <v-icon icon="mdi-school" size="24" color="white" />
                            </v-avatar>
                            <div>
                                <div class="text-h6 font-weight-bold text-secondary" style="line-height: 1.15">
                                    SAMS
                                </div>
                                <div class="text-caption text-medium-emphasis" style="line-height: 1.25">
                                    Student Attendance Management System
                                </div>
                            </div>
                        </div>

                        <v-divider class="mb-6" />

                        <div v-if="authState.user" class="d-flex flex-column ga-4">
                            <div>
                                <h1 class="text-h6 font-weight-bold text-high-emphasis">
                                    Welcome back, {{ authState.user.name }}
                                </h1>
                                <p class="text-body-2 text-medium-emphasis mt-1 mb-0">
                                    You are already signed in. Continue to your dashboard to manage or view attendance.
                                </p>
                            </div>
                            <v-btn
                                color="primary"
                                size="large"
                                block
                                prepend-icon="mdi-view-dashboard-outline"
                                @click="goDashboard"
                            >
                                Go to Dashboard
                            </v-btn>
                        </div>

                        <template v-else>
                            <div class="mb-5">
                                <h1 class="text-h6 font-weight-bold text-high-emphasis">Sign in to SAMS</h1>
                                <p class="text-body-2 text-medium-emphasis mt-1 mb-0">
                                    Access your account to manage attendance, schedules, and reports.
                                </p>
                            </div>

                            <v-alert v-if="errorMessage" type="error" class="mb-4" density="compact">
                                {{ errorMessage }}
                            </v-alert>

                            <v-form @submit.prevent="submit" class="d-flex flex-column ga-4">
                                <v-text-field
                                    v-model="form.email"
                                    type="email"
                                    label="Email address"
                                    prepend-inner-icon="mdi-email-outline"
                                    autocomplete="email"
                                    required
                                />

                                <v-text-field
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    label="Password"
                                    prepend-inner-icon="mdi-lock-outline"
                                    :append-inner-icon="showPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
                                    autocomplete="current-password"
                                    required
                                    @click:append-inner="showPassword = !showPassword"
                                />

                                <v-btn
                                    type="submit"
                                    color="primary"
                                    size="large"
                                    block
                                    :loading="processing"
                                    prepend-icon="mdi-login"
                                    class="mt-1"
                                >
                                    Log in
                                </v-btn>

                                <div class="d-flex align-center ga-3 my-1">
                                    <v-divider />
                                    <span class="text-caption text-medium-emphasis">or</span>
                                    <v-divider />
                                </div>

                                <div class="text-center text-body-2 text-medium-emphasis">
                                    Don't have an account?
                                    <router-link
                                        to="/register"
                                        class="text-primary font-weight-medium text-decoration-none"
                                    >
                                        Register
                                    </router-link>
                                </div>
                            </v-form>
                        </template>
                    </v-col>

                    <v-col
                        cols="12"
                        md="6"
                        class="d-none d-md-flex flex-column align-center justify-center pa-10 text-center text-white"
                        style="background: linear-gradient(155deg, #0b1c38 0%, #0f2851 55%, #123b82 100%)"
                    >
                        <v-avatar color="rgba(255, 255, 255, 0.12)" size="96" rounded="xl" class="mb-5">
                            <v-icon icon="mdi-school-outline" size="52" color="white" />
                        </v-avatar>
                        <div class="text-h3 font-weight-bold text-white" style="letter-spacing: -0.02em">SAMS</div>
                        <v-divider
                            color="rgba(147, 197, 253, 0.45)"
                            thickness="2"
                            class="my-4"
                            style="width: 112px"
                        />
                        <div
                            class="text-caption font-weight-semibold text-blue-lighten-4 text-uppercase"
                            style="letter-spacing: 0.2em; max-width: 260px"
                        >
                            Student Attendance<br />Management System
                        </div>
                    </v-col>
                </v-row>
            </v-card>
        </v-main>
    </v-app>
</template>
