/** Pure helpers of the dashboard home (resources/js/pages/Dashboard.tsx), unit-tested. */

const numbers = new Intl.NumberFormat('id-ID');

export function formatNumber(value: number): string {
    return numbers.format(value);
}

/** Whole percent of part in total, 0 when total is 0. */
export function percentOf(part: number, total: number): number {
    return total > 0 ? Math.round((part / total) * 100) : 0;
}

/** Filled share of a quota for a progress bar, capped at 100. */
export function quotaPercent(count: number, quota: number): number {
    return quota > 0 ? Math.min(100, Math.round((count / quota) * 100)) : 100;
}

/** The step to do next: the first open required step, else the first open step, else null. */
export function nextStep<T extends { done: boolean; required: boolean }>(steps: T[]): T | null {
    return steps.find((s) => !s.done && s.required) ?? steps.find((s) => !s.done) ?? null;
}

/** SVG polyline points for a sparkline of values in a width × height box with padding; '' for no values. */
export function sparkline(values: number[], width: number, height: number, pad: number): string {
    if (values.length === 0) {
        return '';
    }

    const max = Math.max(1, ...values);
    const step = (width - 2 * pad) / Math.max(1, values.length - 1);

    return values
        .map((value, i) => {
            const x = Math.round((pad + i * step) * 10) / 10;
            const y = Math.round((height - pad - (value / max) * (height - 2 * pad)) * 10) / 10;

            return `${x},${y}`;
        })
        .join(' ');
}
