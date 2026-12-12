import type { Translate } from './room-schema';

/** Seats in use and left of a session: "18/20 kursi · sisa 2", or "20/20 kursi · penuh". */
export function seatText(row: { filled: number; quota: number; free: number }, t: Translate): string {
    return row.free === 0
        ? t('TesJadwal.seatsFull', [row.filled, row.quota])
        : t('TesJadwal.seatsLeft', [row.filled, row.quota, row.free]);
}

/** Share of seats taken, 0…100 (0 without seats). */
export function fillPercent(filled: number, quota: number): number {
    return quota > 0 ? Math.min(100, Math.round((filled / quota) * 100)) : 0;
}
