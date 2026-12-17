import type { PageProps } from '@/types';

/**
 * Props of Kirim Pesan (overhaul stage 14, D-158), built by Modules\Pesan\Controllers\KirimPesan. Keep in step.
 */

export interface Option {
    value: string;
    label: string;
}

export interface Template {
    id: number;
    name: string;
    body: string;
    /** True for templates picked here only (no automatic event). */
    manual: boolean;
    /** Label of the automatic event ("Pendaftaran diterima"), or null. */
    event: string | null;
}

export interface Filter {
    /** Key of `filter[<key>]`: gelombang, sesi, kelas, status, berkas, tes, hasil. */
    key: string;
    label: string;
    options: Option[];
}

export interface PickedChild {
    id: number;
    name: string;
    number: string;
    className: string;
    /** Has a valid WhatsApp number. */
    hasNumber: boolean;
}

export interface Selection {
    template: number | null;
    filters: Record<string, string>;
    ids: number[];
    picked: PickedChild[];
}

export interface Preview {
    total: number;
    valid: number;
    skipped: number;
    example: { name: string; number: string; phone: string | null; body: string } | null;
}

export interface FallbackRow {
    id: number;
    name: string;
    number: string;
    /** The contact number as typed, or null without a valid one. */
    phone: string | null;
    /** wa.me link with the rendered message, or null without a valid number. */
    url: string | null;
}

export interface Fallback {
    data: FallbackRow[];
    page: number;
    lastPage: number;
    total: number;
}

export type KirimPesanProps = PageProps<{
    templates: Template[];
    filters: Filter[];
    provider: { connected: boolean; fake: boolean; canSetUp: boolean };
    selection: Selection;
    /** Null until a template is chosen. */
    preview: Preview | null;
    /** Recipients with ready-message links: only without a provider and with a template. */
    fallback: Fallback | null;
    /** Search results (partial reload with `cari`). */
    found?: PickedChild[];
    schedule: { min: string; timezone: string };
    /** One-time key of this screen: a second post with it opens the first send-out. */
    token: string;
    links: {
        index: string;
        send: string;
        history: string;
        templates: string | null;
        provider: string | null;
    };
}>;

export type Mode = 'filter' | 'pick';

export interface Draft {
    templateId: number | null;
    mode: Mode;
    filters: Record<string, string>;
    picked: PickedChild[];
}
