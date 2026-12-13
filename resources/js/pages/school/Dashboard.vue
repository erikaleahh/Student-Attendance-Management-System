<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';

const props = defineProps<{
    counts: Record<string, number>;
    today?: Record<string, number>;
    sessionsToday?: number;
    rate30?: number | null;
    trend?: { date: string; total: number; rate: number }[];
    low?: {
        id: number;
        student_number: string;
        name: string;
        total: number;
        rate: number;
    }[];
    recentActivity?: {
        id: number;
        action: string;
        student: string;
        subject: string;
        status: string;
        when: string;
    }[];
    upcomingClasses?: {
        id: number;
        subject: string;
        section: string;
        time: string;
        room: string | null;
    }[];
}>();

const page = usePage();
const user = computed(() => (page.props as any).auth?.user);
const isAdmin = computed(() => user.value?.role === 'admin');

const statCards = computed(() => {
    const c = props.counts ?? {};
    const studentsVal = c['Students'] ?? c['My students'] ?? 0;
    const studentsLabel = 'My students' in c ? 'My Students' : 'Total Students';
    const thirdVal = c['Subjects'] ?? c['My sections'] ?? 0;
    const thirdLabel = 'My sections' in c ? 'My Sections' : 'Total Subjects';

    return [
        {
            label: studentsLabel,
            value: studentsVal,
            icon: 'mdi-account-group',
            color: '#2563eb',
            bg: '#eff6ff',
        },
        {
            label: 'Attendance Rate (30d)',
            value:
                props.rate30 !== null && props.rate30 !== undefined
                    ? `${props.rate30}%`
                    : '—',
            icon: 'mdi-calendar-check',
            color: '#10b981',
            bg: '#ecfdf5',
        },
        {
            label: thirdLabel,
            value: thirdVal,
            icon: 'mdi-book-open-variant',
            color: '#7c3aed',
            bg: '#f5f3ff',
        },
        {
            label: "Today's Sessions",
            value: props.sessionsToday ?? 0,
            icon: 'mdi-calendar-clock',
            color: '#f59e0b',
            bg: '#fffbeb',
        },
    ];
});

const quickActions = computed(() => [
    {
        title: 'Take Attendance',
        icon: 'mdi-clipboard-check',
        href: '/school/attendance',
        color: '#2563eb',
        bg: '#eff6ff',
    },
    {
        title: 'Manage Students',
        icon: 'mdi-account-school',
        href: '/school/students',
        color: '#10b981',
        bg: '#ecfdf5',
    },
    {
        title: 'View Reports',
        icon: 'mdi-chart-box',
        href: '/school/reports',
        color: '#7c3aed',
        bg: '#f5f3ff',
    },
    {
        title: isAdmin.value ? 'Users & Approvals' : 'My Schedules',
        icon: isAdmin.value ? 'mdi-account-key' : 'mdi-calendar-clock',
        href: isAdmin.value ? '/school/users' : '/school/schedules',
        color: '#f59e0b',
        bg: '#fffbeb',
    },
]);

// 7-day SVG chart points
const chartPoints = computed(() => {
    const data = props.trend ?? [];
    if (!data.length) return [];
    const w = 560;
    const h = 150;
    const padX = 24;
    const padY = 16;
    const usableW = w - padX * 2;
    const usableH = h - padY * 2;

    return data.map((d, i) => {
        const x =
            data.length === 1
                ? w / 2
                : padX + (i / (data.length - 1)) * usableW;
        const y =
            padY +
            usableH -
            (Math.max(0, Math.min(100, d.rate)) / 100) * usableH;
        return { ...d, x, y };
    });
});

const polylinePoints = computed(() =>
    chartPoints.value.map((p) => `${p.x},${p.y}`).join(' '),
);
const areaPoints = computed(() => {
    if (!chartPoints.value.length) return '';
    const first = chartPoints.value[0];
    const last = chartPoints.value[chartPoints.value.length - 1];
    return `${first.x},134 ${polylinePoints.value} ${last.x},134`;
});

const hoveredIndex = ref<number | null>(null);
const activePoint = computed(() =>
    hoveredIndex.value !== null
        ? chartPoints.value[hoveredIndex.value]
        : (chartPoints.value[chartPoints.value.length - 1] ?? null),
);

const chipColors = ['primary', 'success', 'purple', 'warning', 'info'];
</script>

<template>
    <Head title="Dashboard" />
    <SchoolLayout>
        <!-- Welcome Banner -->
        <v-card
            rounded="xl"
            flat
            class="mb-5 overflow-hidden text-white"
            style="
                background: linear-gradient(135deg, #0f2544 0%, #1d4ed8 100%);
            "
        >
            <v-card-text
                class="pa-5 pa-md-7 d-flex align-center justify-space-between ga-4"
            >
                <div>
                    <div class="text-h5 text-md-h4 font-weight-bold mb-1">
                        Welcome back, {{ user?.name ?? 'User' }}!
                    </div>
                    <div
                        class="text-body-2"
                        style="color: rgba(255, 255, 255, 0.82)"
                    >
                        Manage attendance. Monitor records. Build a better
                        academic community.
                    </div>
                </div>
                <v-icon
                    icon="mdi-school-outline"
                    size="64"
                    class="d-none d-sm-flex"
                    style="opacity: 0.22"
                />
            </v-card-text>
        </v-card>

        <!-- Stat Cards -->
        <v-row dense class="mb-4">
            <v-col v-for="card in statCards" :key="card.label" cols="6" md="3">
                <v-card rounded="xl" flat border class="h-100">
                    <v-card-text class="pa-3 pa-md-4 d-flex align-center ga-3">
                        <v-avatar
                            :style="{ backgroundColor: card.bg }"
                            size="44"
                            class="flex-shrink-0"
                        >
                            <v-icon
                                :icon="card.icon"
                                :color="card.color"
                                size="24"
                            />
                        </v-avatar>
                        <div class="min-w-0">
                            <div
                                class="text-h5 text-md-h4 font-weight-bold"
                                style="line-height: 1.1"
                            >
                                {{ card.value }}
                            </div>
                            <div
                                class="text-caption text-medium-emphasis text-truncate mt-1"
                            >
                                {{ card.label }}
                            </div>
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>

        <!-- Attendance Overview Chart + Quick Actions -->
        <v-row dense class="mb-4">
            <v-col cols="12" lg="8">
                <v-card rounded="xl" flat border class="h-100">
                    <v-card-title
                        class="d-flex align-center justify-space-between px-4 pt-4 pb-1"
                    >
                        <div
                            class="d-flex align-center ga-2 text-subtitle-1 font-weight-bold"
                        >
                            <v-icon
                                icon="mdi-chart-areaspline"
                                color="primary"
                                size="20"
                            />
                            Attendance Overview
                        </div>
                        <v-chip size="small" color="primary" variant="tonal"
                            >Last 7 Days</v-chip
                        >
                    </v-card-title>
                    <v-card-text class="px-4 pb-4">
                        <div v-if="chartPoints.length">
                            <div
                                v-if="activePoint"
                                class="d-flex align-center justify-space-between text-caption mb-2"
                            >
                                <span class="text-medium-emphasis"
                                    >Date:
                                    <strong>{{
                                        activePoint.date
                                    }}</strong></span
                                >
                                <span>
                                    Rate:
                                    <strong class="text-primary"
                                        >{{ activePoint.rate }}%</strong
                                    >
                                    ({{ activePoint.total }} records)
                                </span>
                            </div>
                            <svg
                                viewBox="0 0 560 165"
                                class="w-100"
                                style="height: 180px; overflow: visible"
                            >
                                <defs>
                                    <linearGradient
                                        id="samsArea"
                                        x1="0"
                                        y1="0"
                                        x2="0"
                                        y2="1"
                                    >
                                        <stop
                                            offset="0%"
                                            stop-color="#2563eb"
                                            stop-opacity="0.28"
                                        />
                                        <stop
                                            offset="100%"
                                            stop-color="#2563eb"
                                            stop-opacity="0.02"
                                        />
                                    </linearGradient>
                                </defs>
                                <line
                                    v-for="y in [16, 45.5, 75, 104.5, 134]"
                                    :key="y"
                                    x1="24"
                                    :y1="y"
                                    x2="536"
                                    :y2="y"
                                    stroke="#e5e7eb"
                                    stroke-dasharray="3 3"
                                />
                                <polygon
                                    :points="areaPoints"
                                    fill="url(#samsArea)"
                                />
                                <polyline
                                    fill="none"
                                    stroke="#2563eb"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    :points="polylinePoints"
                                />
                                <g
                                    v-for="(p, idx) in chartPoints"
                                    :key="p.date"
                                >
                                    <circle
                                        :cx="p.x"
                                        :cy="p.y"
                                        r="5"
                                        fill="#ffffff"
                                        stroke="#2563eb"
                                        stroke-width="2.5"
                                        style="cursor: pointer"
                                        @mouseenter="hoveredIndex = idx"
                                    />
                                    <text
                                        :x="p.x"
                                        y="156"
                                        text-anchor="middle"
                                        font-size="10"
                                        fill="#6b7280"
                                    >
                                        {{ p.date.slice(5) }}
                                    </text>
                                </g>
                            </svg>
                        </div>
                        <div
                            v-else
                            class="text-medium-emphasis py-10 text-center"
                        >
                            No attendance sessions recorded in the last 7 days
                            yet.
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>

            <v-col cols="12" lg="4">
                <v-card rounded="xl" flat border class="h-100">
                    <v-card-title
                        class="d-flex align-center ga-2 text-subtitle-1 font-weight-bold px-4 pt-4 pb-2"
                    >
                        <v-icon
                            icon="mdi-lightning-bolt"
                            color="warning"
                            size="20"
                        />
                        Quick Actions
                    </v-card-title>
                    <v-card-text class="px-4 pb-4">
                        <v-row dense>
                            <v-col
                                v-for="qa in quickActions"
                                :key="qa.title"
                                cols="6"
                            >
                                <v-card
                                    rounded="lg"
                                    flat
                                    :style="{
                                        backgroundColor: qa.bg,
                                        cursor: 'pointer',
                                    }"
                                    class="pa-3 d-flex flex-column align-center h-100 justify-center text-center"
                                    @click="router.visit(qa.href)"
                                >
                                    <v-icon
                                        :icon="qa.icon"
                                        :color="qa.color"
                                        size="26"
                                        class="mb-2"
                                    />
                                    <div
                                        class="text-caption font-weight-bold"
                                        style="color: #1f2937"
                                    >
                                        {{ qa.title }}
                                    </div>
                                </v-card>
                            </v-col>
                        </v-row>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>

        <!-- Recent Activity + Upcoming Classes -->
        <v-row dense>
            <v-col cols="12" lg="6">
                <v-card rounded="xl" flat border class="h-100">
                    <v-card-title
                        class="d-flex align-center justify-space-between px-4 pt-4 pb-1"
                    >
                        <div
                            class="d-flex align-center ga-2 text-subtitle-1 font-weight-bold"
                        >
                            <v-icon
                                icon="mdi-clock-outline"
                                color="primary"
                                size="20"
                            />
                            Recent Activity
                        </div>
                        <v-btn
                            variant="text"
                            size="small"
                            color="primary"
                            @click="router.visit('/school/records')"
                        >
                            View All →
                        </v-btn>
                    </v-card-title>
                    <v-card-text class="px-4 pb-4">
                        <div
                            v-if="recentActivity?.length"
                            class="d-flex flex-column ga-3"
                        >
                            <div
                                v-for="item in recentActivity"
                                :key="item.id"
                                class="d-flex align-center justify-space-between ga-2"
                            >
                                <div class="d-flex align-center ga-2 min-w-0">
                                    <v-icon
                                        :icon="
                                            item.action === 'updated'
                                                ? 'mdi-pencil-circle'
                                                : 'mdi-check-circle'
                                        "
                                        :color="
                                            item.action === 'updated'
                                                ? 'warning'
                                                : 'success'
                                        "
                                        size="18"
                                    />
                                    <div class="text-body-2 text-truncate">
                                        <strong>{{ item.student }}</strong>
                                        marked
                                        <strong>{{ item.status }}</strong>
                                        <span class="text-medium-emphasis"
                                            >({{ item.subject }})</span
                                        >
                                    </div>
                                </div>
                                <span
                                    class="text-caption text-medium-emphasis text-no-wrap"
                                    >{{ item.when }}</span
                                >
                            </div>
                        </div>
                        <div
                            v-else
                            class="text-medium-emphasis py-6 text-center"
                        >
                            No recent attendance activity yet.
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>

            <v-col cols="12" lg="6">
                <v-card rounded="xl" flat border class="h-100">
                    <v-card-title
                        class="d-flex align-center justify-space-between px-4 pt-4 pb-1"
                    >
                        <div
                            class="d-flex align-center ga-2 text-subtitle-1 font-weight-bold"
                        >
                            <v-icon
                                icon="mdi-calendar-today"
                                color="primary"
                                size="20"
                            />
                            Today's Classes
                        </div>
                        <v-btn
                            variant="text"
                            size="small"
                            color="primary"
                            @click="router.visit('/school/schedules')"
                        >
                            View Schedule →
                        </v-btn>
                    </v-card-title>
                    <v-card-text class="px-4 pb-4">
                        <div
                            v-if="upcomingClasses?.length"
                            class="d-flex flex-column ga-2"
                        >
                            <div
                                v-for="(c, idx) in upcomingClasses"
                                :key="c.id"
                                class="d-flex align-center justify-space-between ga-2 flex-wrap py-1"
                            >
                                <div class="d-flex align-center ga-2">
                                    <v-chip
                                        size="small"
                                        :color="
                                            chipColors[idx % chipColors.length]
                                        "
                                        variant="tonal"
                                    >
                                        {{ c.subject }}
                                    </v-chip>
                                    <span
                                        class="text-body-2 font-weight-medium"
                                        >{{ c.section }}</span
                                    >
                                </div>
                                <div
                                    class="text-caption text-medium-emphasis d-flex align-center ga-3"
                                >
                                    <span
                                        ><v-icon
                                            icon="mdi-clock-outline"
                                            size="14"
                                            class="mr-1"
                                        />{{ c.time }}</span
                                    >
                                    <span v-if="c.room"
                                        ><v-icon
                                            icon="mdi-map-marker-outline"
                                            size="14"
                                            class="mr-1"
                                        />Room {{ c.room }}</span
                                    >
                                </div>
                            </div>
                        </div>
                        <div
                            v-else
                            class="text-medium-emphasis py-6 text-center"
                        >
                            No classes scheduled for today.
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>
    </SchoolLayout>
</template>
