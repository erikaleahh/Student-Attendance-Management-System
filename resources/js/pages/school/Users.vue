<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useDisplay } from 'vuetify';
import SchoolLayout from '@/layouts/SchoolLayout.vue';

const { mdAndUp } = useDisplay();

const props = defineProps<{
    users: {
        id: number;
        name: string;
        email: string;
        role: string;
        is_active: boolean;
        linked: string | null;
    }[];
}>();

const page = usePage();
const me = computed(() => (page.props as any).auth?.user?.id);
const error = computed(() => (page.props as any).errors?.user);

const search = ref('');
const pendingCount = computed(
    () => props.users.filter((u) => !u.is_active).length,
);
const filtered = computed(() => {
    const q = search.value.toLowerCase();
    return props.users.filter(
        (u) =>
            !q ||
            u.name.toLowerCase().includes(q) ||
            u.email.toLowerCase().includes(q),
    );
});

const confirmRegistration = (u: {
    id: number;
    name: string;
    email: string;
}) => {
    if (
        confirm(
            `Confirm ${u.name} and email an auto-generated numeric password to ${u.email}?`,
        )
    ) {
        router.put(
            `/school/users/${u.id}/confirm`,
            {},
            { preserveScroll: true },
        );
    }
};

const changeRole = (id: number, role: string) =>
    router.put(`/school/users/${id}/role`, { role }, { preserveScroll: true });

const toggle = (id: number) =>
    router.put(`/school/users/${id}/status`, {}, { preserveScroll: true });

const resetPassword = (u: { id: number; name: string }) => {
    if (confirm(`Generate a new temporary password for ${u.name}?`)) {
        router.put(
            `/school/users/${u.id}/password`,
            {},
            { preserveScroll: true },
        );
    }
};

const deleteUser = (u: { id: number; name: string }) => {
    if (confirm(`Delete user account ${u.name}?`)) {
        router.delete(`/school/users/${u.id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Users" />
    <SchoolLayout>
        <h1 class="text-h5 mb-4">User Accounts</h1>

        <v-alert v-if="error" type="error" class="mb-4" :text="error" />

        <v-alert
            v-if="pendingCount > 0"
            type="warning"
            variant="tonal"
            class="mb-4"
        >
            {{ pendingCount }} pending registration(s) awaiting confirmation.
            Confirming activates the account and emails an auto-generated
            numeric password.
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
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Linked to</th>
                        <th>Active</th>
                        <th></th>
                    </tr>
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
                                @update:model-value="
                                    (v: string) => changeRole(u.id, v)
                                "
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
                        <td class="text-no-wrap text-right">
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
                            <v-btn
                                icon="mdi-lock-reset"
                                size="small"
                                variant="text"
                                title="Generate temporary password"
                                @click="resetPassword(u)"
                            />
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
            <v-card v-for="u in filtered" :key="u.id" variant="elevated">
                <v-card-text class="pb-2">
                    <div class="d-flex align-start justify-space-between ga-2">
                        <div class="min-w-0">
                            <div
                                class="text-subtitle-1 font-weight-medium text-truncate"
                            >
                                {{ u.name }}
                            </div>
                            <div
                                class="text-body-2 text-medium-emphasis text-truncate"
                            >
                                {{ u.email }}
                            </div>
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
                            @update:model-value="
                                (v: string) => changeRole(u.id, v)
                            "
                        />
                        <v-chip size="small" variant="tonal">
                            {{ u.linked ?? 'Unlinked' }}
                        </v-chip>
                    </div>
                </v-card-text>
                <v-card-actions class="ga-2 flex-wrap px-4 pt-0 pb-3">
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
                    <v-btn
                        size="small"
                        variant="text"
                        prepend-icon="mdi-lock-reset"
                        @click="resetPassword(u)"
                    >
                        Password
                    </v-btn>
                    <v-btn
                        size="small"
                        color="error"
                        variant="text"
                        icon="mdi-delete"
                        :disabled="u.id === me"
                        @click="deleteUser(u)"
                    />
                </v-card-actions>
            </v-card>
        </div>
    </SchoolLayout>
</template>
