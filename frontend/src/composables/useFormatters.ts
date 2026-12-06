import { getActivePinia } from 'pinia';
import { useSettingsStore } from '@/stores/settings.store';

export function useFormatters() {
    function resolveDefaultSymbol(): string {
        if (getActivePinia()) {
            return useSettingsStore().currencySymbol;
        }
        return '₱';
    }

    function formatCurrency(value: string | number | null | undefined, symbol?: string): string {
        const resolvedSymbol = symbol ?? resolveDefaultSymbol();
        const num = Number.parseFloat(String(value ?? 0));
        if (Number.isNaN(num)) return `${resolvedSymbol}0.00`;
        return `${resolvedSymbol}${num.toLocaleString('en-PH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        })}`;
    }

    function formatDate(isoString?: string | null): string {
        if (!isoString) return '—';
        const d = new Date(isoString);
        if (Number.isNaN(d.getTime())) return isoString;
        return d.toLocaleDateString('en-PH', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
        });
    }

    function formatDateTime(isoString?: string | null): string {
        if (!isoString) return '—';
        const d = new Date(isoString);
        if (Number.isNaN(d.getTime())) return isoString;
        return d.toLocaleString('en-PH', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    }

    return {
        formatCurrency,
        formatDate,
        formatDateTime,
    };
}
