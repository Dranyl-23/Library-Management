import axios, { type AxiosError, type AxiosInstance } from 'axios';
import type { NormalizedApiError } from '@/types/library';

const AUTH_TOKEN_KEY = 'lms_auth_token';

type UnauthorizedHandler = () => void;
let unauthorizedHandler: UnauthorizedHandler | null = null;

export function registerUnauthorizedHandler(handler: UnauthorizedHandler | null): void {
    unauthorizedHandler = handler;
}

export function getStoredAuthToken(): string | null {
    return sessionStorage.getItem(AUTH_TOKEN_KEY);
}

export function setStoredAuthToken(token: string | null): void {
    if (token) {
        sessionStorage.setItem(AUTH_TOKEN_KEY, token);
    } else {
        sessionStorage.removeItem(AUTH_TOKEN_KEY);
    }
}

const apiClient: AxiosInstance = axios.create({
    baseURL: import.meta.env.VITE_API_BASE_URL || '/api/v1',
    timeout: 15000,
    headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

apiClient.interceptors.request.use((config) => {
    const token = getStoredAuthToken();
    if (token && config.headers) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

apiClient.interceptors.response.use(
    (response) => response,
    (error: AxiosError<{ message?: string; error_code?: string; errors?: Record<string, string[]> }>) => {
        const status = error.response?.status;
        const data = error.response?.data || {};
        const requestUrl = error.config?.url || '';

        if (status === 401) {
            const hadToken = Boolean(getStoredAuthToken());
            setStoredAuthToken(null);
            if (hadToken && !requestUrl.includes('/auth/login') && unauthorizedHandler) {
                unauthorizedHandler();
            }
        }

        const normalizedError: NormalizedApiError = new Error(
            data.message || error.message || 'An unexpected network error occurred.'
        );
        normalizedError.status = status;
        normalizedError.errorCode = data.error_code || 'API_ERROR';
        normalizedError.validationErrors = data.errors || {};
        normalizedError.raw = error;

        return Promise.reject(normalizedError);
    }
);

export default apiClient;
