import { createRouter, createWebHistory } from 'vue-router';
import { registerApiAuthHandlers } from '@/lib/api';
import { authState, fetchMe } from '@/stores/auth';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', name: 'home', component: () => import('@/pages/Welcome.vue') },
        { path: '/login', redirect: '/' },
        { path: '/register', name: 'register', component: () => import('@/pages/Register.vue') },
        {
            path: '/change-password',
            name: 'change-password',
            component: () => import('@/pages/school/ChangePassword.vue'),
            meta: { auth: true },
        },
        {
            path: '/my-attendance',
            name: 'my-attendance',
            component: () => import('@/pages/school/MyAttendance.vue'),
            meta: { auth: true, roles: ['student'] },
        },
        {
            path: '/school',
            name: 'school-dashboard',
            component: () => import('@/pages/school/Dashboard.vue'),
            meta: { auth: true, roles: ['admin', 'teacher'] },
        },
        {
            path: '/school/students',
            name: 'school-students',
            component: () => import('@/pages/school/Students.vue'),
            meta: { auth: true, roles: ['admin', 'teacher'] },
        },
        {
            path: '/school/attendance',
            name: 'school-attendance',
            component: () => import('@/pages/school/Attendance.vue'),
            meta: { auth: true, roles: ['admin', 'teacher'] },
        },
        {
            path: '/school/records',
            name: 'school-records',
            component: () => import('@/pages/school/Records.vue'),
            meta: { auth: true, roles: ['admin', 'teacher'] },
        },
        {
            path: '/school/reports',
            name: 'school-reports',
            component: () => import('@/pages/school/Reports.vue'),
            meta: { auth: true, roles: ['admin', 'teacher'] },
        },
        {
            path: '/school/schedules',
            name: 'school-schedules',
            component: () => import('@/pages/school/Schedules.vue'),
            meta: { auth: true, roles: ['admin', 'teacher'] },
        },
        {
            path: '/school/setup',
            name: 'school-setup',
            component: () => import('@/pages/school/Setup.vue'),
            meta: { auth: true, roles: ['admin'] },
        },
        {
            path: '/school/subjects',
            name: 'school-subjects',
            component: () => import('@/pages/school/Subjects.vue'),
            meta: { auth: true, roles: ['admin'] },
        },
        {
            path: '/school/users',
            name: 'school-users',
            component: () => import('@/pages/school/Users.vue'),
            meta: { auth: true, roles: ['admin'] },
        },
        {
            path: '/school/audit',
            name: 'school-audit',
            component: () => import('@/pages/school/Audit.vue'),
            meta: { auth: true, roles: ['admin'] },
        },
        { path: '/:pathMatch(.*)*', redirect: '/' },
    ],
});

router.beforeEach(async (to) => {
    if (!authState.loaded) {
        await fetchMe();
    }

    const user = authState.user;

    if (to.meta.auth && !user) {
        return { name: 'home' };
    }

    if (user?.must_change_password && to.name !== 'change-password') {
        return { name: 'change-password' };
    }

    const roles = to.meta.roles as string[] | undefined;
    if (roles && user && !roles.includes(user.role)) {
        return user.role === 'student' ? '/my-attendance' : '/school';
    }
});

registerApiAuthHandlers({
    onUnauthorized: () => {
        authState.user = null;
        authState.pendingRegistrations = 0;
        if (router.currentRoute.value.name !== 'home') {
            router.push('/');
        }
    },
    onMustChangePassword: () => {
        if (authState.user) {
            authState.user.must_change_password = true;
        }
        if (router.currentRoute.value.name !== 'change-password') {
            router.push('/change-password');
        }
    },
});

export default router;
