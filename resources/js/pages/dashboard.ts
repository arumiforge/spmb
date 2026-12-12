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
