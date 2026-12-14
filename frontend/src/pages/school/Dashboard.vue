<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import EmptyState from '@/components/common/EmptyState.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { api } from '@/lib/api';
import { authState } from '@/stores/auth';

const router = useRouter();
const user = computed(() => authState.user);
const isAdmin = computed(() => user.value?.role === 'admin');

const counts = ref<Record<string, number>>({});
const sessionsToday = ref(0);
const rate30 = ref<number | null>(null);
const trend = ref<{ date: string; total: number; rate: number }[]>([]);
const recentActivity = ref<{ id: number; action: string; student: string; subject: string; status: string; when: string }[]>([]);
const upcomingClasses = ref<{ id: number; subject: string; section: string; time: string; room: string | null }[]>([]);

onMounted(async () => {
    const data = await api.get<any>('/school/dashboard');
    counts.value = data.counts ?? {};
    sessionsToday.value = data.sessionsToday ?? 0;
    rate30.value = data.rate30 ?? null;
    trend.value = data.trend ?? [];
    recentActivity.value = data.recentActivity ?? [];
    upcomingClasses.value = data.upcomingClasses ?? [];
});

const statCards = computed(() => {
    const c = counts.value;
    const studentsVal = c['Students'] ?? c['My students'] ?? 0;
    const studentsLabel = 'My students' in c ? 'My Students' : 'Total Students';
    const thirdVal = c['Subjects'] ?? c['My sections'] ?? 0;
    const thirdLabel = 'My sections' in c ? 'My Sections' : 'Total Subjects';

    return [
        { label: studentsLabel, value: studentsVal, icon: 'mdi-account-group', color: '#2563eb', bg: '#eff6ff' },
        {
            label: 'Attendance Rate (30d)',
            value: rate30.value !== null ? `${rate30.value}%` : '—',
            icon: 'mdi-calendar-check',
            color: '#10b981',
            bg: '#ecfdf5',
        },
        { label: thirdLabel, value: thirdVal, icon: 'mdi-book-open-variant', color: '#7c3aed', bg: '#f5f3ff' },
        { label: "Today's Sessions", value: sessionsToday.value, icon: 'mdi-calendar-clock', color: '#f59e0b', bg: '#fffbeb' },
    ];
});

const quickActions = computed(() => [
    { title: 'Take Attendance', icon: 'mdi-clipboard-check', href: '/school/attendance', color: '#2563eb', bg: '#eff6ff' },
    { title: 'Manage Students', icon: 'mdi-account-school', href: '/school/students', color: '#10b981', bg: '#ecfdf5' },
    { title: 'View Reports', icon: 'mdi-chart-box', href: '/school/reports', color: '#7c3aed', bg: '#f5f3ff' },
    {
        title: isAdmin.value ? 'Users & Approvals' : 'My Schedules',
        icon: isAdmin.value ? 'mdi-account-key' : 'mdi-calendar-clock',
        href: isAdmin.value ? '/school/users' : '/school/schedules',
        color: '#f59e0b',
        bg: '#fffbeb',
    },
]);

const sparklineValues = computed(() => trend.value.map((d) => d.rate));
const sparklineLabels = computed(() => trend.value.map((d) => d.date.slice(5)));
const latestPoint = computed(() => (trend.value.length ? trend.value[trend.value.length - 1] : null));

const chipColors = ['primary', 'success', 'purple', 'warning', 'info'];
</script>

<template>
    <SchoolLayout>
        <v-card
            rounded="xl"
            flat
            class="mb-5 text-white overflow-hidden"
            style="background: linear-gradient(135deg, #0f2544 0%, #1d4ed8 100%)"
        >
            <v-card-text class="pa-5 pa-md-7 d-flex align-center justify-space-between ga-4">
                <div>
                    <div class="text-h5 text-md-h4 font-weight-bold mb-1">Welcome back, {{ user?.name ?? 'User' }}!</div>
                    <div class="text-body-2" style="color: rgba(255, 255, 255, 0.82)">
                        Manage attendance. Monitor records. Build a better academic community.
                    </div>
                </div>
                <v-icon icon="mdi-school-outline" size="64" class="d-none d-sm-flex" style="opacity: 0.22" />
            </v-card-text>
        </v-card>

        <v-row dense class="mb-4">
            <v-col v-for="card in statCards" :key="card.label" cols="6" md="3">
                <v-card rounded="xl" flat border class="fill-height">
                    <v-card-text class="pa-3 pa-md-4 d-flex align-center ga-3">
                        <v-avatar :style="{ backgroundColor: card.bg }" size="44" class="flex-shrink-0">
                            <v-icon :icon="card.icon" :color="card.color" size="24" />
                        </v-avatar>
                        <div class="min-w-0">
                            <div class="text-h5 text-md-h4 font-weight-bold" style="line-height: 1.1">{{ card.value }}</div>
                            <div class="text-caption text-medium-emphasis text-truncate mt-1">{{ card.label }}</div>
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>

        <v-row dense class="mb-4">
            <v-col cols="12" lg="8">
                <v-card rounded="xl" flat border class="fill-height">
                    <v-card-title class="d-flex align-center justify-space-between px-4 pt-4 pb-1">
                        <div class="d-flex align-center ga-2 text-subtitle-1 font-weight-bold">
                            <v-icon icon="mdi-chart-areaspline" color="primary" size="20" />
                            Attendance Overview
                        </div>
                        <v-chip size="small" color="primary" variant="tonal">Last 7 Days</v-chip>
                    </v-card-title>
                    <v-card-text class="px-4 pb-4">
                        <div v-if="trend.length">
                            <div v-if="latestPoint" class="d-flex align-center justify-space-between text-caption mb-3">
                                <span class="text-medium-emphasis">
                                    Latest: <strong>{{ latestPoint.date }}</strong>
                                </span>
                                <span>
                                    Rate: <strong class="text-primary tabular-nums">{{ latestPoint.rate }}%</strong>
                                    ({{ latestPoint.total }} records)
                                </span>
                            </div>
                            <v-sparkline
                                :model-value="sparklineValues"
                                :labels="sparklineLabels"
                                color="primary"
                                line-width="3"
                                padding="12"
                                smooth
                                auto-draw
                                height="140"
                            />
                        </div>
                        <EmptyState
                            v-else
                            icon="mdi-chart-timeline-variant"
                            title="No recent attendance sessions"
                            description="No attendance sessions recorded in the last 7 days yet."
                        />
                    </v-card-text>
                </v-card>
            </v-col>

            <v-col cols="12" lg="4">
                <v-card rounded="xl" flat border class="fill-height">
                    <v-card-title class="d-flex align-center ga-2 text-subtitle-1 font-weight-bold px-4 pt-4 pb-2">
                        <v-icon icon="mdi-lightning-bolt" color="warning" size="20" />
                        Quick Actions
                    </v-card-title>
                    <v-card-text class="px-4 pb-4">
                        <v-row dense>
                            <v-col v-for="qa in quickActions" :key="qa.title" cols="6">
                                <v-card
                                    rounded="lg"
                                    flat
                                    :style="{ backgroundColor: qa.bg, cursor: 'pointer', height: '100%' }"
                                    class="pa-3 text-center d-flex flex-column align-center justify-center"
                                    @click="router.push(qa.href)"
                                >
                                    <v-icon :icon="qa.icon" :color="qa.color" size="26" class="mb-2" />
                                    <div class="text-caption font-weight-bold" style="color: #1f2937">{{ qa.title }}</div>
                                </v-card>
                            </v-col>
                        </v-row>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>

        <v-row dense>
            <v-col cols="12" lg="6">
                <v-card rounded="xl" flat border class="fill-height">
                    <v-card-title class="d-flex align-center justify-space-between px-4 pt-4 pb-1">
                        <div class="d-flex align-center ga-2 text-subtitle-1 font-weight-bold">
                            <v-icon icon="mdi-clock-outline" color="primary" size="20" />
                            Recent Activity
                        </div>
                        <v-btn variant="text" size="small" color="primary" @click="router.push('/school/records')">View All →</v-btn>
                    </v-card-title>
                    <v-card-text class="px-4 pb-4">
                        <div v-if="recentActivity.length" class="d-flex flex-column ga-3">
                            <div v-for="item in recentActivity" :key="item.id" class="d-flex align-center justify-space-between ga-2">
                                <div class="d-flex align-center ga-2 min-w-0">
                                    <v-icon
                                        :icon="item.action === 'updated' ? 'mdi-pencil-circle' : 'mdi-check-circle'"
                                        :color="item.action === 'updated' ? 'warning' : 'success'"
                                        size="18"
                                    />
                                    <div class="text-body-2 text-truncate">
                                        <strong>{{ item.student }}</strong> marked <strong>{{ item.status }}</strong>
                                        <span class="text-medium-emphasis">({{ item.subject }})</span>
                                    </div>
                                </div>
                                <span class="text-caption text-medium-emphasis text-no-wrap">{{ item.when }}</span>
                            </div>
                        </div>
                        <div v-else class="text-center text-medium-emphasis py-6">No recent attendance activity yet.</div>
                    </v-card-text>
                </v-card>
            </v-col>

            <v-col cols="12" lg="6">
                <v-card rounded="xl" flat border class="fill-height">
                    <v-card-title class="d-flex align-center justify-space-between px-4 pt-4 pb-1">
                        <div class="d-flex align-center ga-2 text-subtitle-1 font-weight-bold">
                            <v-icon icon="mdi-calendar-today" color="primary" size="20" />
                            Today's Classes
                        </div>
                        <v-btn variant="text" size="small" color="primary" @click="router.push('/school/schedules')">View Schedule →</v-btn>
                    </v-card-title>
                    <v-card-text class="px-4 pb-4">
                        <div v-if="upcomingClasses.length" class="d-flex flex-column ga-2">
                            <div v-for="(c, idx) in upcomingClasses" :key="c.id" class="d-flex flex-wrap align-center justify-space-between ga-2 py-1">
                                <div class="d-flex align-center ga-2">
                                    <v-chip size="small" :color="chipColors[idx % chipColors.length]" variant="tonal">{{ c.subject }}</v-chip>
                                    <span class="text-body-2 font-weight-medium">{{ c.section }}</span>
                                </div>
                                <div class="text-caption text-medium-emphasis d-flex align-center ga-3">
                                    <span><v-icon icon="mdi-clock-outline" size="14" class="mr-1" />{{ c.time }}</span>
                                    <span v-if="c.room"><v-icon icon="mdi-map-marker-outline" size="14" class="mr-1" />Room {{ c.room }}</span>
                                </div>
                            </div>
                        </div>
                        <div v-else class="text-center text-medium-emphasis py-6">No classes scheduled for today.</div>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>
    </SchoolLayout>
</template>
