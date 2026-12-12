import { z } from 'zod';

import type { useT } from '@/lib/i18n';

import type { AdminDocument, DocumentStatus } from '../../../Pendaftaran/Pages/Admin/types';

type Translate = ReturnType<typeof useT>;

/** The current file of an upload, as AdminDocument and the queue rows send it. */
export type ViewerFile = NonNullable<AdminDocument['file']>;

/** Results of the committee's check (DocumentService::VERDICTS). */
export const VERDICTS = ['diterima', 'perlu_diperbaiki', 'ditolak'] as const;
export type Verdict = (typeof VERDICTS)[number];

/** Longest note the server keeps. */
export const NOTE_MAX = 255;

/** One upload to check: from DocumentsPanel (AdminDocument) or from a queue row. */
export interface ReviewTarget {
    /** student_documents id: the dialog's key. */
    id: number;
    /** Document type name. */
    title: string;
    /** "Nomor · Nama" of the applicant. */
    applicant: string;
    file: ViewerFile;
    status: DocumentStatus;
    note: string | null;
    /** berkas.periksa address. */
    action: string;
}

/** Row of the queue page (Berkas/Periksa). */
export interface QueueRow {
    /** student_documents id. */
    id: number;
    registration: { id: number; number: string; name: string; url: string };
    type: { id: number; name: string };
    status: DocumentStatus;
    statusLabel: string;
    note: string | null;
    file: ViewerFile | null;
    /** berkas.periksa, or null for a cancelled registration. */
    review: string | null;
}

/** Client checks of the review form; the server checks the same (Periksa::verify). */
export function reviewSchema(t: Translate) {
    return z
        .object({
            status: z.string(),
            note: z.string().max(NOTE_MAX, t('Berkas.errNoteTooLong', [String(NOTE_MAX)])),
        })
        .superRefine((values, ctx) => {
            if (!(VERDICTS as readonly string[]).includes(values.status)) {
                ctx.addIssue({ code: 'custom', path: ['status'], message: t('Berkas.errVerdict') });
            } else if (values.status !== 'diterima' && values.note.trim() === '') {
                ctx.addIssue({ code: 'custom', path: ['note'], message: t('Berkas.errNoteRequired') });
            }
        });
}

/** "Diunggah 3 Januari 2027, 08.15 WIB", or "… oleh Bu Sari" when staff uploaded it. */
export function uploadedText(t: Translate, file: ViewerFile): string {
    return file.uploadedBy
        ? t('Berkas.uploadedByLine', [file.uploadedAt, file.uploadedBy])
        : t('Berkas.uploadedAtLine', [file.uploadedAt]);
}

/** Today in the browser's calendar as YYYY-MM-DD (the school and its staff share one time zone). */
export function today(now: Date = new Date()): string {
    const pad = (n: number) => String(n).padStart(2, '0');

    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
}

/** The review target of a document with a file and a review link, or null. */
export function reviewTarget(doc: AdminDocument, applicant: string): ReviewTarget | null {
    if (!doc.file || !doc.links.review || doc.id === null) return null;

    return {
        id: doc.id,
        title: doc.type.name,
        applicant,
        file: doc.file,
        status: doc.status,
        note: doc.note,
        action: doc.links.review,
    };
}

/** The review target of a queue row, or null (no file, or a cancelled registration). */
export function rowTarget(row: QueueRow): ReviewTarget | null {
    if (!row.file || !row.review) return null;

    return {
        id: row.id,
        title: row.type.name,
        applicant: `${row.registration.number} · ${row.registration.name}`,
        file: row.file,
        status: row.status,
        note: row.note,
        action: row.review,
    };
}

/** The first upload still waiting in the rows, skipping the one just checked. */
export function nextTarget(rows: QueueRow[], checkedId: number): ReviewTarget | null {
    for (const row of rows) {
        if (row.id !== checkedId && row.status === 'diunggah') {
            const target = rowTarget(row);
            if (target) return target;
        }
    }

    return null;
}
