<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useDisplay } from 'vuetify';
import PageHeader from '@/components/common/PageHeader.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { api, firstError } from '@/lib/api';
import { authState, fetchMe, showGenerated } from '@/stores/auth';

const { mdAndUp } = useDisplay();

type UserRow = { id: number; name: string; email: string; role: string; is_active: boolean; linked: string | null };
const users = ref<UserRow[]>([]);
const error = ref('');
const search = ref('');
const me = computed(() => authState.user?.id);

const load = async () => {
    const data = await api.get<{ users: UserRow[] }>('/school/users');
    users.value = data.users;
    await fetchMe();
};

onMounted(load);

const pendingCount = computed(() => users.value.filter((u) => !u.is_active).length);
const filtered = computed(() => {
    const q = search.value.toLowerCase();
    return users.value.filter((u) => !q || u.name.toLowerCase().includes(q) || u.email.toLowerCase().includes(q));
});

const confirmRegistration = async (u: UserRow) => {
    if (!confirm(`Confirm ${u.name} and email an auto-generated numeric password to ${u.email}?`)) return;
    error.value = '';
    try {
        const res = await api.put<{ generated: any }>(`/school/users/${u.id}/confirm`);
        showGenerated(res.generated);
        await load();
    } catch (err) {
        error.value = firstError(err);
    }
};

const changeRole = async (id: number, role: string) => {
    error.value = '';
    try {
        await api.put(`/school/users/${id}/role`, { role });
        await load();
    } catch (err) {
        error.value = firstError(err);
    }
};

const toggle = async (id: number) => {
    error.value = '';
    try {
        await api.put(`/school/users/${id}/status`);
        await load();
    } catch (err) {
        error.value = firstError(err);
    }
};

const resetPassword = async (u: UserRow) => {
    if (!confirm(`Generate a new temporary password for ${u.name}?`)) return;
    error.value = '';
    try {
        const res = await api.put<{ generated: any }>(`/school/users/${u.id}/password`);
        showGenerated(res.generated);
    } catch (err) {
        error.value = firstError(err);
    }
};

const deleteUser = async (u: UserRow) => {
    if (!confirm(`Delete user account ${u.name}?`)) return;
    error.value = '';
    try {
        await api.delete(`/school/users/${u.id}`);
        await load();
    } catch (err) {
        error.value = firstError(err);
    }
};
</script>

<template>
    <SchoolLayout>
        <PageHeader
            title="User Accounts"
            subtitle="Approve registrations, manage roles, and reset temporary passwords."
            icon="mdi-account-key-outline"
        />

        <v-alert v-if="error" type="error" class="mb-4" :text="error" />

        <v-alert v-if="pendingCount > 0" type="warning" variant="tonal" class="mb-4">
            {{ pendingCount }} pending registration(s) awaiting confirmation. Confirming activates the account and emails an auto-generated numeric password.
        </v-alert>

        <v-text-field
            v-model="search"
            label="Search name or email"
            prepend-inner-icon="mdi-magnify"
            class="mb-3"
            :style="mdAndUp ? 'max-width: 360px' : undefined"
        />

        <v-card v-if="mdAndUp">
            <v-table density="comfortable">
                <thead>
                    <tr><th>Name</th><th>Email</th><th>Role</th><th>Linked to</th><th>Active</th><th></th></tr>
                </thead>
                <tbody>
                    <tr v-for="u in filtered" :key="u.id">
                        <td>{{ u.name }}</td>
                        <td>{{ u.email }}</td>
                        <td style="width: 160px">
                            <v-select
                                :model-value="u.role"
                                :items="['admin', 'teacher', 'student']"
                                density="compact"
                                hide-details
                                :disabled="u.id === me"
                                @update:model-value="(v: string) => changeRole(u.id, v)"
                            />
                        </td>
                        <td>{{ u.linked ?? '—' }}</td>
                        <td>
                            <v-switch
                                :model-value="u.is_active"
                                color="success"
                                density="compact"
                                hide-details
                                :disabled="u.id === me"
                                @update:model-value="toggle(u.id)"
                            />
                        </td>
                        <td class="text-right text-no-wrap">
                            <v-btn
                                v-if="!u.is_active"
                                color="success"
                                size="small"
                                variant="tonal"
                                prepend-icon="mdi-email-check"
                                class="mr-2"
                                @click="confirmRegistration(u)"
                            >
                                Confirm & Email
                            </v-btn>
                            <v-btn icon="mdi-lock-reset" size="small" variant="text" title="Generate temporary password" @click="resetPassword(u)" />
                            <v-btn
                                icon="mdi-delete"
                                size="small"
                                color="error"
                                variant="text"
                                title="Delete user"
                                :disabled="u.id === me"
                                @click="deleteUser(u)"
                            />
                        </td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <div v-else class="d-flex flex-column ga-3">
            <v-card v-for="u in filtered" :key="u.id">
                <v-card-text class="pb-2">
                    <div class="d-flex align-start justify-space-between ga-2">
                        <div class="min-w-0">
                            <div class="text-subtitle-1 font-weight-medium text-truncate">{{ u.name }}</div>
                            <div class="text-body-2 text-medium-emphasis text-truncate">{{ u.email }}</div>
                        </div>
                        <v-switch
                            :model-value="u.is_active"
                            color="success"
                            density="compact"
                            hide-details
                            :disabled="u.id === me"
                            @update:model-value="toggle(u.id)"
                        />
                    </div>
                    <div class="d-flex align-center ga-3 mt-3">
                        <v-select
                            :model-value="u.role"
                            :items="['admin', 'teacher', 'student']"
                            label="Role"
                            density="compact"
                            hide-details
                            :disabled="u.id === me"
                            @update:model-value="(v: string) => changeRole(u.id, v)"
                        />
                        <v-chip size="small" variant="tonal">{{ u.linked ?? 'Unlinked' }}</v-chip>
                    </div>
                </v-card-text>
                <v-card-actions class="flex-wrap ga-2 px-4 pb-3 pt-0">
                    <v-btn
                        v-if="!u.is_active"
                        color="success"
                        size="small"
                        variant="tonal"
                        prepend-icon="mdi-email-check"
                        @click="confirmRegistration(u)"
                    >
                        Confirm & Email
                    </v-btn>
                    <v-spacer />
                    <v-btn size="small" variant="text" prepend-icon="mdi-lock-reset" @click="resetPassword(u)">Password</v-btn>
                    <v-btn size="small" color="error" variant="text" icon="mdi-delete" :disabled="u.id === me" @click="deleteUser(u)" />
                </v-card-actions>
            </v-card>
        </div>
    </SchoolLayout>
</template>
