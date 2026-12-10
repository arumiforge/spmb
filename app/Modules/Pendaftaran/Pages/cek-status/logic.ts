import type { StatusTone } from '@/components/spmb/status';
import { statusTone } from '@/components/spmb/status';
import { checkFile } from '@/components/spmb/file-rules';

import type { ApplicantDocument, StatusArea } from './types';

/**
 * Pure helpers of the applicant pages (overhaul stage 6), kept apart from the components so Vitest can check
 * them without a browser.
 */

export type Translate = (
    key: string,
    replacements?: Record<string, string | number> | Array<string | number>,
) => string;

/** Browser check of /cek-status before posting: field name → message key, empty when both are filled in. */
export function checkLookup(values: { number: string; birth_date: string }): Record<string, string> {
    const errors: Record<string, string> = {};
    if (values.number.trim() === '') {
        errors.number = 'CekStatus.numberNeeded';
    }
    if (!/^\d{4}-\d{2}-\d{2}$/.test(values.birth_date.trim())) {
        errors.birth_date = 'CekStatus.birthNeeded';
    }

    return errors;
}

/** The registration number as the server compares it: no spaces, upper case. */
export function normaliseNumber(value: string): string {
    return value.replace(/\s+/g, '').toUpperCase();
}

/** Colour of an area: placeholders stay neutral; the rest follow the shared status tones. */
export function areaTone(area: StatusArea): StatusTone {
    if (area.status === null) {
        return 'neutral';
    }

    return statusTone(area.group, area.status);
}

/** Documents the committee asked to replace ("Perlu diganti"). */
export function needsReplacing(document: ApplicantDocument): boolean {
    return document.kind === 'upload' && (document.status === 'ditolak' || document.status === 'perlu_diperbaiki');
}

/** Upload documents first (those to replace on top), then paper documents due at registration, then later. */
export function sortDocuments(documents: ApplicantDocument[]): ApplicantDocument[] {
    const rank = (d: ApplicantDocument) =>
        needsReplacing(d)
            ? 0
            : d.kind === 'upload'
              ? 1
              : d.due === 'registration'
                ? 2
                : d.due === 'reregistration'
                  ? 3
                  : 4;

    return documents
        .map((document, index) => ({ document, index }))
        .sort((a, b) => rank(a.document) - rank(b.document) || a.index - b.index)
        .map(({ document }) => document);
}

/** Message for a file the server would refuse anyway (wrong type or too large), or null when it may be sent. */
export function fileProblem(file: File, document: ApplicantDocument, t: Translate): string | null {
    const problem = checkFile(file, document.accept, document.maxBytes > 0 ? document.maxBytes : undefined);
    if (problem === null) {
        return null;
    }

    return problem.kind === 'size'
        ? t('CekStatus.tooLarge', [document.maxLabel])
        : t('CekStatus.wrongType', [document.formats]);
}

/** Fields of /cek-status/ubah grouped by section, in form order. */
export const ADDRESS_FIELDS = ['address', 'rt', 'rw', 'village', 'district', 'regency', 'province', 'postal_code'];

export function splitFields(fields: string[]): { address: string[]; contact: string[] } {
    return {
        address: fields.filter((f) => ADDRESS_FIELDS.includes(f)),
        contact: fields.filter((f) => !ADDRESS_FIELDS.includes(f)),
    };
}

/** Only the fields that differ from what is saved (trimmed), so an unchanged form says "nothing changed". */
export function changedFields(saved: Record<string, string>, current: Record<string, string>): string[] {
    return Object.keys(current).filter((key) => (current[key] ?? '').trim() !== (saved[key] ?? '').trim());
}
