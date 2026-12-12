import { describe, expect, it } from 'vitest';

import { translate } from '@/lib/i18n';

import { choiceLabel, isIsoDate, numberRange, previewQuery, rangeUrl, removeSchema, seatSchema } from './logic';
import type { SessionChoice } from './types';

const texts = {
    TesPenjadwalan: {
        sessionOption: '{0} · sisa {1} kursi',
        sessionOptionFull: '{0} · penuh',
        pastOption: '(sudah lewat)',
        err: {
            sessionRequired: 'Pilih sesi tes terlebih dahulu.',
            sessionFull: 'Sesi ini sudah penuh.',
            sessionFullMove: 'Sesi tujuan sudah penuh.',
            sessionFullNoRight: 'Pilih sesi lain yang masih ada kursinya.',
            reason: 'Tulis alasan, minimal {0} huruf.',
            reasonTooLong: 'Paling banyak {0} huruf.',
        },
    },
};
const t = (key: string, replacements?: Parameters<typeof translate>[2]) => translate(texts, key, replacements);

const choice = (value: string, free: number, extra: Partial<SessionChoice> = {}): SessionChoice => ({
    value,
    label: 'Sabtu, 12 Juni 2027 · 07.30–09.30 WIB · Ruang 1',
    sessionLabel: null,
    free,
    quota: 20,
    past: false,
    ...extra,
});

const rules = { choices: [choice('1', 3), choice('2', 0)], minReason: 5, maxReason: 255 };

function issues(result: { success: boolean; error?: { issues: Array<{ path: PropertyKey[]; message: string }> } }) {
    return Object.fromEntries((result.error?.issues ?? []).map((issue) => [issue.path.join('.'), issue.message]));
}

describe('penjadwalan logic', () => {
    it('shows a number range only for more than one applicant', () => {
        expect(numberRange('PMB-1', 'PMB-9', 9)).toBe('PMB-1 – PMB-9');
        expect(numberRange('PMB-1', 'PMB-1', 1)).toBe('PMB-1');
    });

    it('builds the preview query and checks dates', () => {
        expect(previewQuery('', '2027-06-01')).toEqual({ mulai: '2027-06-01', lihat: '1' });
        expect(previewQuery('4', '2027-06-01')).toEqual({ gelombang: '4', mulai: '2027-06-01', lihat: '1' });
        expect(isIsoDate('2027-02-29')).toBe(false);
        expect(isIsoDate('2028-02-29')).toBe(true);
        expect(isIsoDate('12/06/2027')).toBe(false);
    });

    it('labels choices with free seats, full and past', () => {
        expect(choiceLabel(t, choice('1', 3, { sessionLabel: 'Sesi Pagi' }))).toBe(
            'Sabtu, 12 Juni 2027 · 07.30–09.30 WIB · Ruang 1 · Sesi Pagi · sisa 3 kursi',
        );
        expect(choiceLabel(t, choice('2', 0, { past: true }))).toBe(
            'Sabtu, 12 Juni 2027 · 07.30–09.30 WIB · Ruang 1 · penuh (sudah lewat)',
        );
    });

    it('replaces the date range and goes back to page 1', () => {
        expect(rangeUrl('/admin/tes/riwayat-jadwal?page=3&q=Budi', { dari: '2027-06-01', sampai: '' })).toBe(
            '/admin/tes/riwayat-jadwal?q=Budi&dari=2027-06-01',
        );
        expect(rangeUrl('/admin/tes/riwayat-jadwal?dari=2027-06-01&sampai=2027-06-30', { dari: '', sampai: '' })).toBe(
            '/admin/tes/riwayat-jadwal',
        );
    });

    it('checks the move form: session, full session and reason', () => {
        const move = seatSchema(t, { ...rules, reasonRequired: true, canOverQuota: false });
        expect(issues(move.safeParse({ session_id: '', reason: '', over_quota: false }))).toEqual({
            session_id: 'Pilih sesi tes terlebih dahulu.',
            reason: 'Tulis alasan, minimal 5 huruf.',
        });
        expect(issues(move.safeParse({ session_id: '2', reason: 'Sakit demam', over_quota: true }))).toEqual({
            session_id: 'Pilih sesi lain yang masih ada kursinya.',
        });
        expect(move.safeParse({ session_id: '1', reason: '  Sakit  ', over_quota: false }).success).toBe(true);
        expect(issues(move.safeParse({ session_id: '1', reason: 'x'.repeat(256), over_quota: false }))).toEqual({
            reason: 'Paling banyak 255 huruf.',
        });

        const atur = seatSchema(t, { ...rules, reasonRequired: true, canOverQuota: true });
        expect(issues(atur.safeParse({ session_id: '2', reason: 'Sakit demam', over_quota: false }))).toEqual({
            over_quota: 'Sesi tujuan sudah penuh.',
        });
        expect(atur.safeParse({ session_id: '2', reason: 'Sakit demam', over_quota: true }).success).toBe(true);
    });

    it('lets a first seat go without a reason', () => {
        const assign = seatSchema(t, { ...rules, reasonRequired: false, canOverQuota: true });
        expect(assign.safeParse({ session_id: '1', reason: '', over_quota: false }).success).toBe(true);
        expect(issues(assign.safeParse({ session_id: '2', reason: '', over_quota: false }))).toEqual({
            over_quota: 'Sesi ini sudah penuh.',
        });
    });

    it('needs a reason to remove a seat', () => {
        const remove = removeSchema(t, { minReason: 5, maxReason: 255 });
        expect(issues(remove.safeParse({ reason: ' ab ' }))).toEqual({ reason: 'Tulis alasan, minimal 5 huruf.' });
        expect(remove.safeParse({ reason: 'Mengundurkan diri' }).success).toBe(true);
    });
});
