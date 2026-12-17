import type { OriginalRow, ReregistrationStatus } from './types';

/** Address hash of the core tabs; extension tabs use their own key ("wawancara", "pembayaran"). */
export const CORE_TABS = { summary: 'ringkasan', documents: 'berkas-asli' } as const;

/** The tab the address hash names (#berkas-asli), or the first one. */
export function initialTab(available: string[], hash: string): string {
    const slug = decodeURIComponent(hash.replace(/^#/, ''));

    return available.includes(slug) ? slug : (available[0] ?? CORE_TABS.summary);
}

/** Received required originals and how many are required. */
export function requiredProgress(rows: OriginalRow[]): { received: number; required: number } {
    const required = rows.filter((row) => row.required);

    return { received: required.filter((row) => row.received !== null).length, required: required.length };
}

/** Whether the re-registration has ended (only daftar-ulang.setujui reopens it). */
export function isClosed(status: ReregistrationStatus): boolean {
    return status === 'sudah' || status === 'mengundurkan_diri' || status === 'batal';
}

/** Address of one paper original action. */
export function originalUrl(
    base: string,
    typeId: number,
    action: 'terima' | 'kembalikan' | 'batalkan' | 'catatan',
): string {
    return `${base}/${typeId}/${action}`;
}
