import { z } from 'zod';

import type { StatusTone } from '@/components/spmb/status';
import type { useT } from '@/lib/i18n';

import type { SessionChoice } from './types';

type Translate = ReturnType<typeof useT>;

/** "PMB-2027-0001 – PMB-2027-0020", or the single number when the session gets one applicant. */
export function numberRange(first: string, last: string, count: number): string {
    return count > 1 && last !== '' && last !== first ? `${first} – ${last}` : first;
}

/** Query of the preview visit: `?gelombang=&mulai=&lihat=1` (the wave is left out for all waves). */
export function previewQuery(wave: string, from: string): Record<string, string> {
    return { ...(wave === '' ? {} : { gelombang: wave }), mulai: from, lihat: '1' };
}

/** Whether a date field holds a real calendar date as YYYY-MM-DD. */
export function isIsoDate(value: string): boolean {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
    const date = new Date(`${value}T00:00:00Z`);

    return !Number.isNaN(date.getTime()) && date.toISOString().slice(0, 10) === value;
}

/** "Sabtu, 12 Juni 2027 · 07.30–09.30 WIB · Ruang 1 · Sesi Pagi · sisa 3 kursi", "… · penuh", "(sudah lewat)". */
export function choiceLabel(t: Translate, choice: SessionChoice): string {
    const name = choice.sessionLabel ? `${choice.label} · ${choice.sessionLabel}` : choice.label;
    const seats =
        choice.free > 0
            ? t('TesPenjadwalan.sessionOption', [name, String(choice.free)])
            : t('TesPenjadwalan.sessionOptionFull', [name]);

    return choice.past ? `${seats} ${t('TesPenjadwalan.pastOption')}` : seats;
}

export interface SeatRules {
    choices: SessionChoice[];
    minReason: number;
    maxReason: number;
    /** A move needs a reason; giving a first seat does not. */
    reasonRequired: boolean;
    /** Staff with tes.atur may put someone into a full session after ticking the box. */
    canOverQuota: boolean;
}

/** Client checks of the give/move form; the server checks the same (JadwalPendaftar, Scheduler). */
export function seatSchema(t: Translate, rules: SeatRules) {
    return z
        .object({ session_id: z.string(), reason: z.string(), over_quota: z.boolean() })
        .superRefine((values, ctx) => {
            const choice = rules.choices.find((c) => c.value === values.session_id);
            if (!choice) {
                ctx.addIssue({
                    code: 'custom',
                    path: ['session_id'],
                    message: t('TesPenjadwalan.err.sessionRequired'),
                });
            } else if (choice.free <= 0 && !rules.canOverQuota) {
                ctx.addIssue({
                    code: 'custom',
                    path: ['session_id'],
                    message: t('TesPenjadwalan.err.sessionFullNoRight'),
                });
            } else if (choice.free <= 0 && !values.over_quota) {
                ctx.addIssue({
                    code: 'custom',
                    path: ['over_quota'],
                    message: t(
                        rules.reasonRequired ? 'TesPenjadwalan.err.sessionFullMove' : 'TesPenjadwalan.err.sessionFull',
                    ),
                });
            }
            reasonIssues(t, values.reason, rules).forEach((message) =>
                ctx.addIssue({ code: 'custom', path: ['reason'], message }),
            );
        });
}

/** Client checks of the remove form: a reason of at least minReason letters. */
export function removeSchema(t: Translate, rules: Pick<SeatRules, 'minReason' | 'maxReason'>) {
    return z.object({ reason: z.string() }).superRefine((values, ctx) => {
        reasonIssues(t, values.reason, { ...rules, reasonRequired: true }).forEach((message) =>
            ctx.addIssue({ code: 'custom', path: ['reason'], message }),
        );
    });
}

function reasonIssues(
    t: Translate,
    reason: string,
    rules: Pick<SeatRules, 'minReason' | 'maxReason' | 'reasonRequired'>,
): string[] {
    const length = [...reason.trim()].length;
    if (rules.reasonRequired && length < rules.minReason) {
        return [t('TesPenjadwalan.err.reason', [String(rules.minReason)])];
    }
    if (length > rules.maxReason) {
        return [t('TesPenjadwalan.err.reasonTooLong', [String(rules.maxReason)])];
    }

    return [];
}

/** Tone of each kind of change (test_schedule_changes.kind). */
export const kindTones: Record<string, StatusTone> = {
    allocated: 'info',
    assigned: 'info',
    moved: 'warning',
    removed: 'danger',
};

/** The address with the date range replaced and the table back on page 1. */
export function rangeUrl(currentUrl: string, range: { dari: string; sampai: string }): string {
    const url = new URL(currentUrl, 'http://localhost');
    url.searchParams.delete('page');
    for (const key of ['dari', 'sampai'] as const) {
        if (range[key] !== '' && isIsoDate(range[key])) {
            url.searchParams.set(key, range[key]);
        } else {
            url.searchParams.delete(key);
        }
    }
    const search = url.searchParams.toString();

    return `${url.pathname}${search ? `?${search}` : ''}`;
}
