import type { PublicPageProps } from '@/components/public/types';

/**
 * Props of the public registration pages (overhaul stage 5). Written by hand: keep in step with
 * Modules\Pendaftaran\Controllers\Daftar (index() and done()).
 *
 * Posted field names are the FormFields keys (full_name, father_name, contact_phone, …) plus the names in
 * DaftarValues below; the server answers validation problems with the shared `errors` prop under the same
 * names (`statements`, `documents.<documentTypeId>`, `origin_school_name`, …).
 */

/** How the public form asks a field (FormFields modes `staff` and `hidden` are never sent). */
export type FieldMode = 'required' | 'optional';

/** FormFields keys shown on the public form with their mode, in form order. */
export type DaftarFields = Record<string, FieldMode>;

export interface DaftarClass {
    id: number;
    /** One digit, the `{K}` number token. */
    code: number;
    /** In the page's language (falls back to Indonesian). */
    name: string;
    description: string | null;
}

export interface DaftarStatement {
    id: number;
    /** null = shown for every class. */
    classTypeId: number | null;
    code: string;
    /** In the page's language. */
    text: string;
    version: number;
    required: boolean;
}

/** A document type asked inside the form (D-118: `in_form`, kind upload). */
export interface DaftarDocument {
    id: number;
    code: string;
    name: string;
    description: string | null;
    required: boolean;
    /** MIME types and extensions for FileDrop, e.g. ['image/jpeg', 'image/png', '.jpg', 'application/pdf']. */
    accept: string[];
    /** Friendly list, e.g. "JPG, PNG, atau PDF". */
    formats: string;
    maxBytes: number;
    /** The school's example letter; when present the page also says the SD/MI's own format is accepted. */
    template: { url: string; label: string } | null;
}

/** A file already held as an upload draft for this form (survives a reload for 24 hours). */
export interface DaftarUpload {
    documentTypeId: number;
    name: string;
    size: number;
}

export type ClosedReason = 'switched_off' | 'no_wave' | 'full' | 'sequence_full';

export interface DaftarClosed {
    reason: ClosedReason;
    /** The next wave of the year that opens later ("dibuka …"), only for no_wave. */
    nextWave: { name: string; opensAt: string; opensAtLabel: string } | null;
}

export interface DaftarLinks {
    /** POST the form here (Inertia visit). */
    submit: string;
    /** POST multipart `document_type_id` + `berkas` → 200 {upload: DaftarUpload} | 422/429 {message}. */
    upload: string;
    /** POST `document_type_id` → 200 {ok: true}. */
    removeUpload: string;
    /** GET ?q= → [{id, npsn, name, level, district, regency, province}] (429 {message} when throttled). */
    schoolSearch: string;
    /** GET ?induk=<code> → [{code, name}] (no induk: provinces); null when the region list is not loaded. */
    regionChildren: string | null;
    requirements: string;
    schedule: string;
    status: string;
    home: string;
}

export type DaftarProps = PublicPageProps<{
    /** Set when online registration cannot be used; every other prop below may then be empty. */
    closed: DaftarClosed | null;
    academicYear: string;
    /** The wave open now (the server still decides the wave from the time of saving, D-121). */
    wave: { name: string; closesAt: string; closesAtLabel: string } | null;
    classes: DaftarClass[];
    statements: DaftarStatement[];
    fields: DaftarFields;
    documents: DaftarDocument[];
    uploads: DaftarUpload[];
    links: DaftarLinks;
}>;

/** Values the form posts besides the FormFields keys. */
export interface DaftarValues {
    class_type_id: string;
    method: 'mandiri' | 'dibantu' | '';
    /** '0' no guardian, '1' has a guardian (D-107). */
    has_guardian: '0' | '1';
    /** Id from the SD/MI list, or '' when the name is typed. */
    origin_school_id: string;
    province_code: string;
    regency_code: string;
    district_code: string;
    village_code: string;
    /** Ids of the ticked statements (D-116). */
    statements: number[];
    /** Honeypot, always empty. */
    website: string;
}

export type DaftarSelesaiProps = PublicPageProps<{
    done: {
        number: string;
        name: string;
        className: string;
        waveName: string;
        /** Private link (D-008), shown once. */
        link: string;
        method: 'mandiri' | 'dibantu';
    };
    /** Paper documents to bring and when (D-118, by method). */
    paperDocuments: { name: string; due: 'registration' | 'reregistration' }[];
    /** The wave's "test schedule to be announced" flag (D-121). */
    testPending: boolean;
    links: { status: string; home: string };
}>;
