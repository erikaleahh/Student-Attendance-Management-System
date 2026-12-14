const BASE_URL = (import.meta.env.VITE_API_URL ?? '').replace(/\/+$/, '');

export interface ApiError extends Error {
    status: number;
    errors: Record<string, string[]>;
}

type AuthEventHandlers = {
    onUnauthorized?: () => void;
    onMustChangePassword?: () => void;
};

const handlers: AuthEventHandlers = {};

export function registerApiAuthHandlers(next: AuthEventHandlers): void {
    handlers.onUnauthorized = next.onUnauthorized;
    handlers.onMustChangePassword = next.onMustChangePassword;
}

export function getToken(): string | null {
    return localStorage.getItem('sams_token');
}

export function setToken(token: string | null): void {
    if (token) {
        localStorage.setItem('sams_token', token);
    } else {
        localStorage.removeItem('sams_token');
    }
}

export function apiUrl(path: string): string {
    const clean = path.startsWith('/') ? path : `/${path}`;
    return `${BASE_URL}/api${clean}`;
}

async function request<T>(method: string, path: string, body?: unknown): Promise<T> {
    const headers: Record<string, string> = {
        Accept: 'application/json',
    };

    const token = getToken();
    if (token) {
        headers.Authorization = `Bearer ${token}`;
    }

    if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
    }

    const res = await fetch(apiUrl(path), {
        method,
        headers,
        body: body !== undefined ? JSON.stringify(body) : undefined,
    });

    const text = await res.text();
    const data = text ? JSON.parse(text) : {};

    if (!res.ok) {
        if (res.status === 401 && path !== '/login') {
            setToken(null);
            handlers.onUnauthorized?.();
        } else if (res.status === 403 && data.must_change_password) {
            handlers.onMustChangePassword?.();
        }

        const message =
            res.status === 429
                ? 'Too many requests. Please wait a minute and try again.'
                : (data.message ?? 'Request failed');

        const err = new Error(message) as ApiError;
        err.status = res.status;
        err.errors = data.errors ?? {};
        throw err;
    }

    return data as T;
}

export const api = {
    get: <T>(path: string) => request<T>('GET', path),
    post: <T>(path: string, body?: unknown) => request<T>('POST', path, body),
    put: <T>(path: string, body?: unknown) => request<T>('PUT', path, body),
    delete: <T>(path: string) => request<T>('DELETE', path),
};

export function firstError(err: unknown, fallback = 'Something went wrong.'): string {
    const e = err as Partial<ApiError>;
    const firstField = e?.errors ? Object.values(e.errors).flat()[0] : undefined;
    return firstField || e?.message || fallback;
}
