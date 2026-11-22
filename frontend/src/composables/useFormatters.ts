export function useFormatters() {
    function formatCurrency(value: string | number | null | undefined, symbol = '₱'): string {
        const num = Number.parseFloat(String(value ?? 0));
        if (Number.isNaN(num)) return `${symbol}0.00`;
        return `${symbol}${num.toLocaleString('en-PH', {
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
