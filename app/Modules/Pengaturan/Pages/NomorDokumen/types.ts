/**
 * Shapes NomorPendaftaranController and JenisDokumenController send to their pages (D-224, D-226).
 */
import type { SettingFieldMeta } from '../../components';

export interface Option {
    value: string;
    label: string;
}

/** One code of the number pattern (NumberPattern::tokens()) with its short name for the button. */
export interface PatternToken {
    token: string;
    label: string;
    short: string;
}

export interface NumberExample {
    /** First year of the current academic year (this calendar year when there is none). */
    year: number;
    /** Name of the current academic year, e.g. "2027/2028"; null when there is none. */
    yearName: string | null;
    wave: number;
    class: number;
    counter: number;
    minCounter: number;
    maxCounter: number;
    maxLength: number;
}

export interface NomorPendaftaranProps {
    title: string;
    description: string;
    fields: SettingFieldMeta[];
    values: Record<string, unknown>;
    tokens: PatternToken[];
    example: NumberExample;
    action: string;
    /** GET `?format=` → PatternCheck. */
    previewUrl: string;
}

/** Answer of the preview endpoint. */
export interface PatternCheck {
    preview: string;
    problems: string[];
    valid: boolean;
}

export type DocumentTypeRow = App.Modules.Pengaturan.Data.DocumentTypeData & {
    urls: {
        update: string;
        active: string;
        destroy: string;
        templateUpload: string;
        templateRemove: string;
        templateDownload: string | null;
    };
};

export interface DocumentOptions {
    extensions: string[];
    kinds: Option[];
    dues: Option[];
    minSizeKb: number;
    maxSizeKb: number;
    templateMaxKb: number;
    templateExtensions: string[];
}

export interface JenisDokumenProps {
    title: string;
    description: string;
    types: DocumentTypeRow[];
    options: DocumentOptions;
    urls: { store: string; reorder: string };
}
