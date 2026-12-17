import type { Draft, Selection } from './types';

/** Query string parameters of a draft: `templat`, `filter[<key>]` (filter mode) or `pilih` (picked ids). */
export function draftParams(draft: Draft): Record<string, string | Record<string, string>> {
    const params: Record<string, string | Record<string, string>> = {};

    if (draft.templateId !== null) params.templat = String(draft.templateId);

    if (draft.mode === 'pick') {
        if (draft.picked.length > 0) params.pilih = draft.picked.map((child) => child.id).join(',');
    } else {
        const filters = Object.fromEntries(Object.entries(draft.filters).filter(([, value]) => value !== ''));
        if (Object.keys(filters).length > 0) params.filter = filters;
    }

    return params;
}

/** The POST body of "Kirim": the draft plus when to send and the screen's one-time key. */
export function sendPayload(
    draft: Draft,
    when: 'sekarang' | 'nanti',
    at: string,
    token: string,
): Record<string, string | Record<string, string>> {
    return { ...draftParams(draft), waktu: when, ...(when === 'nanti' ? { jadwal: at } : {}), kunci: token };
}

/** The draft the page starts with, from the server's reading of the address. */
export function initialDraft(selection: Selection): Draft {
    return {
        templateId: selection.template,
        mode: selection.picked.length > 0 ? 'pick' : 'filter',
        filters: { ...selection.filters },
        picked: selection.picked,
    };
}

/** Whether the recipients step can go on: picked mode needs at least one child. */
export function recipientsReady(draft: Draft): boolean {
    return draft.mode === 'filter' || draft.picked.length > 0;
}

/** The wizard's steps, in order. */
export const STEP_KEYS = ['template', 'recipients', 'preview', 'send'] as const;

const MONTHS = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

/** "2027-02-03T09:30" → "3 Februari 2027, 09.30 WIB", read as written (no time-zone shift in the browser). */
export function formatLocal(value: string, timezone: string): string {
    const match = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec(value);
    if (!match) return value;
    const [, year, month, day, hour, minute] = match;

    return `${Number(day)} ${MONTHS[Number(month) - 1]} ${year}, ${hour}.${minute}${timezone ? ` ${timezone}` : ''}`;
}
