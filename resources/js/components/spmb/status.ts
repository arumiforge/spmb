export type StatusTone = 'neutral' | 'info' | 'success' | 'warning' | 'danger';

/**
 * Tone per status code, grouped like app/Language/id/Status.php (the labels come from that file through
 * the `t` prop; a page shows them when it loads the `Status` language file). Keep both in step.
 */
export const statusTones: Record<string, Record<string, StatusTone>> = {
    applicant: { registered: 'info', verified: 'success', cancelled: 'danger' },
    documents: { incomplete: 'warning', pending: 'info', to_follow: 'warning', complete: 'success' },
    document: {
        belum: 'neutral',
        diunggah: 'info',
        diterima: 'success',
        ditolak: 'danger',
        perlu_diperbaiki: 'warning',
        pending: 'info',
        valid: 'success',
        invalid: 'danger',
        to_follow: 'warning',
    },
    method: { online: 'neutral', offline: 'neutral' },
    test: {
        unscheduled: 'neutral',
        scheduled: 'info',
        pending: 'info',
        present: 'success',
        absent: 'danger',
        finished: 'success',
        rescheduled: 'warning',
    },
    gender: { L: 'neutral', P: 'neutral' },
};

export function statusTone(group: string, status: string): StatusTone {
    return statusTones[group]?.[status] ?? 'neutral';
}
