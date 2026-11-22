import { ref } from 'vue';
import { defineStore } from 'pinia';

export type ToastType = 'info' | 'success' | 'error';

export interface ToastItem {
    id: number;
    message: string;
    type: ToastType;
}

export const useToastStore = defineStore('toast', () => {
    const toasts = ref<ToastItem[]>([]);
    let nextId = 1;

    function add(message: string, type: ToastType = 'info', duration = 4000): void {
        const id = nextId++;
        toasts.value.push({ id, message, type });
        if (duration > 0) {
            setTimeout(() => remove(id), duration);
        }
    }

    function success(message: string): void {
        add(message, 'success');
    }

    function error(message: string): void {
        add(message, 'error', 5500);
    }

    function remove(id: number): void {
        toasts.value = toasts.value.filter((t) => t.id !== id);
    }

    return { toasts, add, success, error, remove };
});
