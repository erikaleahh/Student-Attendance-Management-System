<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useDisplay } from 'vuetify';

const { mdAndUp } = useDisplay();
const drawer = ref(false);

watch(mdAndUp, (isDesktop) => {
    if (isDesktop) {
        drawer.value = false;
    }
});

const page = usePage();
const user = computed(() => (page.props as any).auth?.user);
const role = computed(() => user.value?.role);
const pendingRegistrations = computed(() =>
    Number((page.props as any).pendingRegistrations ?? 0),
);
const initials = computed(() => {
    const name = String(user.value?.name ?? 'U').trim();
    return name
        .split(/\s+/)
        .slice(0, 2)
        .map((p: string) => p[0]?.toUpperCase() ?? '')
        .join('');
});

const navigate = (href: string) => {
    if (!mdAndUp.value) {
        drawer.value = false;
    }
    router.visit(href);
};

const items = computed(() => {
    if (role.value === 'student') {
        return [
            {
                title: 'My Attendance',
                icon: 'mdi-clipboard-check',
                href: '/my-attendance',
            },
            {
                title: 'Change Password',
                icon: 'mdi-lock',
                href: '/change-password',
            },
        ];
    }

    const isAdmin = role.value === 'admin';

    return [
        { title: 'Dashboard', icon: 'mdi-view-dashboard', href: '/school' },
        ...(isAdmin
            ? [
                  {
                      title: 'Sections & Teachers',
                      icon: 'mdi-cog',
                      href: '/school/setup',
                  },
                  {
                      title: 'Subjects',
                      icon: 'mdi-book-open-variant',
                      href: '/school/subjects',
                  },
              ]
            : []),
        {
            title: 'Students',
            icon: 'mdi-account-school',
            href: '/school/students',
        },
        {
            title: 'Schedules',
            icon: 'mdi-calendar-clock',
            href: '/school/schedules',
        },
        {
            title: 'Take Attendance',
            icon: 'mdi-clipboard-check',
            href: '/school/attendance',
        },
        { title: 'Records', icon: 'mdi-table', href: '/school/records' },
        { title: 'Reports', icon: 'mdi-chart-box', href: '/school/reports' },
        ...(isAdmin
            ? [
                  {
                      title: 'Audit Log',
                      icon: 'mdi-history',
                      href: '/school/audit',
                  },
                  {
                      title: 'Users',
                      icon: 'mdi-account-key',
                      href: '/school/users',
                  },
              ]
            : []),
        {
            title: 'Change Password',
            icon: 'mdi-lock',
            href: '/change-password',
        },
    ];
});

const isActive = (href: string) =>
    href === '/school' ? page.url === '/school' : page.url.startsWith(href);

const logout = () => router.post('/logout');

// One-time generated password popup
const generated = computed(() => (page.props as any).generated);
const dialog = ref(false);
const copied = ref(false);

watch(
    generated,
    (v) => {
        if (v) {
            dialog.value = true;
            copied.value = false;
        }
    },
    { immediate: true },
);

const copy = async () => {
    await navigator.clipboard.writeText(
        `${generated.value.email} / ${generated.value.password}`,
    );
    copied.value = true;
};
</script>

<template>
    <v-app theme="light" style="background-color: #f4f7fb">
        <v-navigation-drawer
            :model-value="mdAndUp ? true : drawer"
            :permanent="mdAndUp"
            :temporary="!mdAndUp"
            width="256"
            color="#0f2544"
            theme="dark"
            border="0"
            @update:model-value="
                (val: boolean) => {
                    if (!mdAndUp) drawer = val;
                }
            "
        >
            <div class="pa-4 text-center">
                <v-avatar color="rgba(255,255,255,0.12)" size="44" class="mb-2">
                    <v-icon icon="mdi-school" size="24" color="white" />
                </v-avatar>
                <div
                    class="text-subtitle-1 font-weight-bold tracking-wide text-white"
                >
                    SAMS
                </div>
                <div
                    class="text-caption"
                    style="color: rgba(255, 255, 255, 0.7); line-height: 1.25"
                >
                    Student Attendance<br />Management System
                </div>
            </div>

            <v-divider
                style="border-color: rgba(255, 255, 255, 0.12)"
                class="mx-3 mb-2"
            />

            <v-list nav density="compact" class="px-3">
                <v-list-item
                    v-for="item in items"
                    :key="item.href"
                    :title="item.title"
                    :prepend-icon="item.icon"
                    :active="isActive(item.href)"
                    active-class="sams-nav-active"
                    rounded="lg"
                    class="mb-1"
                    @click="navigate(item.href)"
                >
                    <template
                        v-if="
                            item.href === '/school/users' &&
                            pendingRegistrations > 0
                        "
                        #append
                    >
                        <v-badge
                            :content="pendingRegistrations"
                            color="warning"
                            inline
                        />
                    </template>
                </v-list-item>
            </v-list>

            <template #append>
                <div class="pa-3">
                    <v-btn
                        block
                        variant="tonal"
                        color="white"
                        prepend-icon="mdi-logout"
                        rounded="lg"
                        @click="logout"
                    >
                        Log out
                    </v-btn>
                </div>
            </template>
        </v-navigation-drawer>

        <v-app-bar
            color="white"
            density="comfortable"
            flat
            style="border-bottom: 1px solid #e5e7eb"
        >
            <v-app-bar-nav-icon v-if="!mdAndUp" @click="drawer = !drawer" />

            <div class="d-flex align-center ga-2 pl-md-4 pl-2">
                <v-avatar
                    color="primary"
                    size="34"
                    class="text-caption font-weight-bold text-white"
                >
                    {{ initials }}
                </v-avatar>
                <div class="text-left" style="line-height: 1.2">
                    <div
                        class="text-body-2 font-weight-medium text-grey-darken-4"
                    >
                        {{ user?.name }}
                    </div>
                    <div
                        class="text-caption text-medium-emphasis text-capitalize"
                    >
                        {{ user?.role }}
                    </div>
                </div>
            </div>

            <v-spacer />
        </v-app-bar>

        <v-main style="background-color: #f4f7fb">
            <v-container fluid class="pa-3 pa-md-6">
                <slot />
            </v-container>
        </v-main>

        <v-dialog v-model="dialog" max-width="460" persistent>
            <v-card v-if="generated" title="Temporary password">
                <v-card-text>
                    <div class="mb-3">
                        Give these login details to
                        <strong>{{ generated.name }}</strong
                        >.
                    </div>
                    <div>
                        <span class="text-medium-emphasis">Email:</span>
                        {{ generated.email }}
                    </div>
                    <div class="text-h6 my-2">
                        <span class="text-body-2 text-medium-emphasis"
                            >Password:</span
                        >
                        {{ generated.password }}
                    </div>
                    <v-alert type="warning" density="compact" class="mt-3">
                        This is shown only once. The user must change it at
                        first login.
                    </v-alert>
                </v-card-text>
                <v-card-actions>
                    <v-btn prepend-icon="mdi-content-copy" @click="copy">{{
                        copied ? 'Copied' : 'Copy'
                    }}</v-btn>
                    <v-spacer />
                    <v-btn color="primary" @click="dialog = false">Done</v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </v-app>
</template>

<style scoped>
:deep(.sams-nav-active) {
    background: linear-gradient(90deg, #2563eb 0%, #1d4ed8 100%) !important;
    color: #ffffff !important;
}
</style>
