export type StatusTone = 'neutral' | 'info' | 'success' | 'warning' | 'danger';

/**
 * Tone per status code, grouped like app/Language/id/Status.php (the labels come from that file through
 * the `t` prop; a page shows them when it loads the `Status` language file). Keep both in step.
 */
export const statusTones: Record<string, Record<string, StatusTone>> = {
    applicant: { registered: 'info', verified: 'success', cancelled: 'danger' },
    documents: { incomplete: 'warning', pending: 'info', to_follow: 'warning', complete: 'success' },
    document: { pending: 'info', valid: 'success', invalid: 'danger', to_follow: 'warning' },
    method: { online: 'neutral', offline: 'neutral' },
    test: { unscheduled: 'neutral', pending: 'info', present: 'success', absent: 'danger', rescheduled: 'warning' },
    gender: { L: 'neutral', P: 'neutral' },
};

export function statusTone(group: string, status: string): StatusTone {
    return statusTones[group]?.[status] ?? 'neutral';
}
