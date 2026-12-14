<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useDisplay } from 'vuetify';
import { useRequiredFields } from '@/composables/useRequiredFields';
import PageHeader from '@/components/common/PageHeader.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { api, firstError } from '@/lib/api';
import { authState } from '@/stores/auth';

const { mdAndUp } = useDisplay();
const router = useRouter();
const forced = computed(() => Boolean(authState.user?.must_change_password));

const form = reactive({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const req = useRequiredFields(form, {
    current_password: 'Current password',
    password: 'New password',
    password_confirmation: 'Confirm new password',
});

const showCurrent = ref(false);
const showNew = ref(false);
const showConfirm = ref(false);
const processing = ref(false);
const errorMessage = ref('');

const save = async () => {
    errorMessage.value = '';
    if (!req.check()) return;
    processing.value = true;
    try {
        const res = await api.put<{ user: typeof authState.user }>('/change-password', form);
        authState.user = res.user;
        router.push(res.user?.role === 'student' ? '/my-attendance' : '/school');
    } catch (err) {
        errorMessage.value = firstError(err, 'Failed to change password.');
    } finally {
        processing.value = false;
    }
};
</script>

<template>
    <SchoolLayout>
        <PageHeader
            title="Change Password"
            subtitle="Update your account password to keep your access secure."
            icon="mdi-lock-outline"
        />

        <v-alert
            v-if="forced"
            type="warning"
            class="mb-4"
            text="You are using a temporary password. Please set your own password to continue."
        />

        <v-alert v-if="errorMessage" type="error" class="mb-4" :text="errorMessage" />

        <v-card max-width="480" style="width: 100%">
            <v-card-text class="d-flex flex-column ga-4 pa-6">
                <v-alert v-if="req.message.value" type="warning" density="compact" class="mb-3" :text="req.message.value" />
                <v-text-field
                    v-model="form.current_password"
                    :type="showCurrent ? 'text' : 'password'"
                    :append-inner-icon="showCurrent ? 'mdi-eye-off' : 'mdi-eye'"
                    label="Current password"
                    :error-messages="req.err('current_password')"
                    @click:append-inner="showCurrent = !showCurrent"
                />
                <v-text-field
                    v-model="form.password"
                    :type="showNew ? 'text' : 'password'"
                    :append-inner-icon="showNew ? 'mdi-eye-off' : 'mdi-eye'"
                    label="New password (min 8)"
                    :error-messages="req.err('password')"
                    @click:append-inner="showNew = !showNew"
                />
                <v-text-field
                    v-model="form.password_confirmation"
                    :type="showConfirm ? 'text' : 'password'"
                    :append-inner-icon="showConfirm ? 'mdi-eye-off' : 'mdi-eye'"
                    label="Confirm new password"
                    :error-messages="req.err('password_confirmation')"
                    @click:append-inner="showConfirm = !showConfirm"
                />
                <v-btn color="primary" :block="!mdAndUp" :loading="processing" @click="save">Save password</v-btn>
            </v-card-text>
        </v-card>
    </SchoolLayout>
</template>
