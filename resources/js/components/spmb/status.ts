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
    channel: { public: 'neutral', admin: 'neutral' },
    score: { draft: 'neutral', approved: 'info', published: 'success' },
    announcement: { draft: 'neutral', approved: 'info', published: 'success' },
    admission: { draft: 'neutral', approved: 'info', published: 'success' },
    result: { none: 'neutral', published: 'success' },
    reregistration: {
        belum: 'neutral',
        dalam_proses: 'info',
        sudah: 'success',
        mengundurkan_diri: 'danger',
        batal: 'danger',
    },
    payment: {
        belum_bayar: 'neutral',
        cicilan: 'warning',
        lunas: 'success',
        lebih_bayar: 'info',
        bebas_biaya: 'success',
    },
    equipment: { belum: 'neutral', sebagian: 'warning', lengkap: 'success' },
    administration: { belum_lengkap: 'warning', lengkap: 'success', ditutup: 'neutral' },
    interview: { belum: 'neutral', dalam_proses: 'info', selesai: 'success', pengecualian_disetujui: 'warning' },
};

export function statusTone(group: string, status: string): StatusTone {
    return statusTones[group]?.[status] ?? 'neutral';
}
