import { reactive } from 'vue';
import { api, getToken, setToken } from '@/lib/api';

export interface AuthUser {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'teacher' | 'student';
    must_change_password: boolean;
}

export interface GeneratedCredentials {
    name: string;
    email: string;
    password: string;
}

export const authState = reactive({
    user: null as AuthUser | null,
    pendingRegistrations: 0,
    loaded: false,
    generated: null as GeneratedCredentials | null,
});

export async function fetchMe(): Promise<AuthUser | null> {
    if (!getToken()) {
        authState.user = null;
        authState.pendingRegistrations = 0;
        authState.loaded = true;
        return null;
    }

    try {
        const data = await api.get<{ user: AuthUser; pendingRegistrations: number }>('/me');
        authState.user = data.user;
        authState.pendingRegistrations = data.pendingRegistrations ?? 0;
    } catch {
        setToken(null);
        authState.user = null;
        authState.pendingRegistrations = 0;
    } finally {
        authState.loaded = true;
    }

    return authState.user;
}

export async function loginUser(email: string, password: string): Promise<AuthUser> {
    const data = await api.post<{
        token: string;
        user: AuthUser;
        pendingRegistrations: number;
    }>('/login', { email, password });

    setToken(data.token);
    authState.user = data.user;
    authState.pendingRegistrations = data.pendingRegistrations ?? 0;
    authState.loaded = true;

    return data.user;
}

export async function logoutUser(): Promise<void> {
    try {
        if (getToken()) {
            await api.post('/logout');
        }
    } finally {
        setToken(null);
        authState.user = null;
        authState.pendingRegistrations = 0;
    }
}

export function showGenerated(generated: GeneratedCredentials | null | undefined): void {
    if (generated) {
        authState.generated = generated;
    }
}
