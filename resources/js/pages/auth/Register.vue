<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

interface SectionOption {
    id: number;
    section_name: string;
    year_level: string;
    school_year: string;
}

defineOptions({
    layout: {
        title: 'Create an account',
        description: 'Register as a student or teacher to get started',
    },
});

defineProps<{
    passwordRules?: string;
    sections: SectionOption[];
}>();

const form = useForm({
    role: 'student' as 'student' | 'teacher',
    first_name: '',
    last_name: '',
    middle_name: '',
    gender: '',
    section_id: '' as string | number,
    email: '',
});

const submit = () => {
    form.post(store.url());
};
</script>

<template>
    <Head title="Register" />

    <form @submit.prevent="submit" class="flex flex-col gap-6">
        <div class="grid gap-4">
            <div class="grid gap-2">
                <Label>Account type</Label>
                <div class="grid grid-cols-2 gap-2">
                    <Button
                        type="button"
                        :variant="
                            form.role === 'student' ? 'default' : 'outline'
                        "
                        class="w-full"
                        data-test="role-student"
                        @click="form.role = 'student'"
                    >
                        Student
                    </Button>
                    <Button
                        type="button"
                        :variant="
                            form.role === 'teacher' ? 'default' : 'outline'
                        "
                        class="w-full"
                        data-test="role-teacher"
                        @click="form.role = 'teacher'"
                    >
                        Teacher
                    </Button>
                </div>
                <InputError :message="form.errors.role" />
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="grid gap-2">
                    <Label for="first_name">First name</Label>
                    <Input
                        id="first_name"
                        v-model="form.first_name"
                        type="text"
                        required
                        v-focus
                        autocomplete="given-name"
                        placeholder="First name"
                    />
                    <InputError :message="form.errors.first_name" />
                </div>

                <div class="grid gap-2">
                    <Label for="last_name">Last name</Label>
                    <Input
                        id="last_name"
                        v-model="form.last_name"
                        type="text"
                        required
                        autocomplete="family-name"
                        placeholder="Last name"
                    />
                    <InputError :message="form.errors.last_name" />
                </div>
            </div>

            <template v-if="form.role === 'student'">
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-2">
                        <Label for="middle_name">Middle name (optional)</Label>
                        <Input
                            id="middle_name"
                            v-model="form.middle_name"
                            type="text"
                            autocomplete="additional-name"
                            placeholder="Middle name"
                        />
                        <InputError :message="form.errors.middle_name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="gender">Gender (optional)</Label>
                        <select
                            id="gender"
                            v-model="form.gender"
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-colors focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <option value="">Select gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                        <InputError :message="form.errors.gender" />
                    </div>
                </div>

                <div v-if="sections.length > 0" class="grid gap-2">
                    <Label for="section_id">Section (optional)</Label>
                    <select
                        id="section_id"
                        v-model="form.section_id"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-colors focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <option value="">Assign later</option>
                        <option
                            v-for="section in sections"
                            :key="section.id"
                            :value="section.id"
                        >
                            {{ section.section_name }} ({{
                                section.year_level
                            }}
                            - {{ section.school_year }})
                        </option>
                    </select>
                    <InputError :message="form.errors.section_id" />
                </div>
            </template>

            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    v-model="form.email"
                    type="email"
                    required
                    autocomplete="email"
                    placeholder="email@example.com"
                />
                <InputError :message="form.errors.email" />
            </div>

            <p class="text-xs text-muted-foreground">
                Your numeric password will be auto-generated and provided by an
                administrator after your account is activated.
            </p>

            <Button
                type="submit"
                class="mt-2 w-full"
                :disabled="form.processing"
                data-test="register-user-button"
            >
                <Spinner v-if="form.processing" />
                Register as {{ form.role }}
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            Already have an account?
            <TextLink :href="login()" class="underline underline-offset-4">
                Log in
            </TextLink>
        </div>
    </form>
</template>
