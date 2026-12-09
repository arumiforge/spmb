import { usePage } from '@inertiajs/react';

import { formatBytes } from '@/components/spmb/file-rules';
import type { SharedProps } from '@/types';

import { CHOICES } from './schema';
import { optionsOf } from './text';
import type { DaftarDocument, DaftarUpload } from './types';

const OPTION_KEYS: Record<string, string> = {
    gender: 'Daftar.genderOptions',
    religion: 'Daftar.religionOptions',
    contact_phone_owner: 'Daftar.ownerOptions',
};

/** Options of a choice field from the language file, falling back to the raw values. */
export function useChoiceOptions(): (key: string) => { value: string; label: string }[] {
    const { t } = usePage<SharedProps>().props;

    return (key) => {
        const path = OPTION_KEYS[key];
        const fromFile = path ? optionsOf(t, path) : [];

        return fromFile.length > 0 ? fromFile : (CHOICES[key] ?? []).map((value) => ({ value, label: value }));
    };
}

const numberLocales = { id: 'id-ID', en: 'en-GB', ar: 'ar-u-nu-latn' } as const;

export function useFormatBytes(): (bytes: number) => string {
    const { locale } = usePage<SharedProps>().props;
    const numberLocale = numberLocales[locale ?? 'id'] ?? 'id-ID';

    return (bytes) => formatBytes(bytes, numberLocale);
}

/** Required documents that have no upload yet. */
export function missingDocuments(documents: DaftarDocument[], uploads: Record<number, DaftarUpload>): DaftarDocument[] {
    return documents.filter((document) => document.required && !uploads[document.id]);
}
