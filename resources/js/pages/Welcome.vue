<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { GraduationCap, Lock, LogIn, Mail } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { dashboard, register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
</script>

<template>
    <Head title="SAMS - Student Attendance Management System" />

    <div
        class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#081528] p-4 sm:p-6"
    >
        <!-- Subtle ambient background shapes -->
        <div
            class="pointer-events-none absolute -top-28 -left-28 h-80 w-80 rounded-full bg-[#13294b]/60"
        />
        <div
            class="pointer-events-none absolute -right-24 -bottom-24 h-72 w-72 rounded-full bg-[#13294b]/50"
        />

        <main
            class="relative z-10 grid w-full max-w-4xl overflow-hidden rounded-2xl bg-white shadow-2xl md:grid-cols-2"
        >
            <!-- Left column: Brand + Login / Dashboard -->
            <div class="flex flex-col justify-center p-6 sm:p-10">
                <div class="mb-6 flex items-center gap-3">
                    <div
                        class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#0f2544] text-white"
                    >
                        <GraduationCap class="h-6 w-6" />
                    </div>
                    <div>
                        <div
                            class="text-xl font-bold tracking-tight text-[#0f2544]"
                        >
                            SAMS
                        </div>
                        <div class="text-xs leading-tight text-slate-500">
                            Student Attendance<br />Management System
                        </div>
                    </div>
                </div>

                <div class="mb-6 h-px bg-slate-200" />

                <!-- Already signed in -->
                <div v-if="$page.props.auth.user" class="space-y-4">
                    <div>
                        <h1 class="text-xl font-bold text-slate-900">
                            Welcome back, {{ $page.props.auth.user.name }}
                        </h1>
                        <p class="mt-1 text-sm text-slate-500">
                            You are already signed in. Continue to your
                            dashboard to manage or view attendance.
                        </p>
                    </div>
                    <Button
                        as-child
                        class="w-full bg-[#1d63dc] text-white hover:bg-[#1552bd]"
                    >
                        <Link :href="dashboard()">Go to Dashboard</Link>
                    </Button>
                </div>

                <!-- Sign in form -->
                <template v-else>
                    <div class="mb-5">
                        <h1 class="text-xl font-bold text-slate-900">
                            Let's get started
                        </h1>
                        <p class="mt-1 text-sm text-slate-500">
                            Access your account to manage attendance and more.
                        </p>
                    </div>

                    <Form
                        v-bind="store.form()"
                        :reset-on-success="['password']"
                        v-slot="{ errors, processing }"
                        class="flex flex-col gap-4"
                    >
                        <div class="grid gap-1.5">
                            <Label for="email" class="sr-only"
                                >Email address</Label
                            >
                            <div class="relative">
                                <Mail
                                    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                                />
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autocomplete="email"
                                    placeholder="Email address"
                                    class="pl-9 text-slate-900"
                                />
                            </div>
                            <InputError :message="errors.email" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="password" class="sr-only"
                                >Password</Label
                            >
                            <div class="relative">
                                <Lock
                                    class="pointer-events-none absolute top-1/2 left-3 z-10 h-4 w-4 -translate-y-1/2 text-slate-400"
                                />
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Password"
                                    class="pl-9 text-slate-900"
                                />
                            </div>
                            <InputError :message="errors.password" />
                        </div>

                        <div class="flex items-center justify-between text-sm">
                            <Label
                                for="remember"
                                class="flex cursor-pointer items-center gap-2 font-normal text-slate-600"
                            >
                                <Checkbox id="remember" name="remember" />
                                <span>Remember me</span>
                            </Label>

                            <TextLink
                                :href="request()"
                                class="text-xs font-medium text-[#1d63dc] hover:underline"
                            >
                                Forgot password?
                            </TextLink>
                        </div>

                        <Button
                            type="submit"
                            class="mt-1 w-full bg-[#1d63dc] text-white hover:bg-[#1552bd]"
                            :disabled="processing"
                            data-test="welcome-login-button"
                        >
                            <Spinner v-if="processing" />
                            <LogIn v-else class="mr-2 h-4 w-4" />
                            Log in
                        </Button>

                        <div
                            class="relative my-1 flex items-center justify-center"
                        >
                            <div class="h-px w-full bg-slate-200" />
                            <span class="bg-white px-3 text-xs text-slate-400"
                                >or</span
                            >
                            <div class="h-px w-full bg-slate-200" />
                        </div>

                        <div class="text-center text-sm text-slate-600">
                            Don't have an account?
                            <TextLink
                                :href="register()"
                                class="font-medium text-[#1d63dc] hover:underline"
                            >
                                Register
                            </TextLink>
                        </div>
                    </Form>
                </template>
            </div>

            <!-- Right column: SAMS brand panel -->
            <div
                class="relative hidden flex-col items-center justify-center overflow-hidden p-10 text-center text-white md:flex"
                style="
                    background: linear-gradient(
                        155deg,
                        #0b1c38 0%,
                        #0f2851 55%,
                        #123b82 100%
                    );
                "
            >
                <!-- Decorative bottom waves -->
                <svg
                    viewBox="0 0 400 140"
                    preserveAspectRatio="none"
                    class="pointer-events-none absolute right-0 bottom-0 left-0 h-36 w-full"
                >
                    <path
                        d="M0,95 C110,45 250,125 400,55 L400,140 L0,140 Z"
                        fill="#1d4ed8"
                        fill-opacity="0.45"
                    />
                    <path
                        d="M0,115 C140,70 280,130 400,80 L400,140 L0,140 Z"
                        fill="#2563eb"
                        fill-opacity="0.55"
                    />
                </svg>

                <div class="relative z-10 flex flex-col items-center">
                    <GraduationCap
                        class="mb-3 h-24 w-24 text-white"
                        stroke-width="1.75"
                    />
                    <div
                        class="text-5xl font-extrabold tracking-tight text-white"
                    >
                        SAMS
                    </div>
                    <div class="my-4 h-0.5 w-28 bg-blue-400/50" />
                    <div
                        class="max-w-xs text-xs font-semibold tracking-[0.22em] text-blue-100 uppercase"
                    >
                        Student Attendance<br />Management System
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
