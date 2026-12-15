/**
 * Pure helpers of Pengaturan → Hasil Seleksi (overhaul stage 13). Same rules as
 * Modules\Pengumuman\Controllers\PengaturanHasil::update().
 */

export interface OutcomeRow {
    /** Stable React key. */
    key: string;
    code: string;
    label: string;
    placed: boolean;
    /** How many admission results use the code (0 for a new row). */
    used: number;
    /** Added on this page and not saved yet: its code may still change. */
    isNew: boolean;
}

export type Translate = (key: string, replacements?: Array<string | number>) => string;

/** A code from a label: "Diterima Bersyarat" → "diterima_bersyarat" (lower case, digits, underscores). */
export function codeFromLabel(label: string, max = 20): string {
    const code = label
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^[^a-z]+/, '')
        .replace(/_+$/, '')
        .slice(0, max)
        .replace(/_+$/, '');

    return code;
}

/** Field errors keyed like the server's (`outcomes`, `outcomes.<n>.code`, `outcomes.<n>.label`, `resultNote`). */
export function checkOutcomes(
    rows: OutcomeRow[],
    note: string,
    limits: { code: number; label: number; note: number; rows: number },
    t: Translate,
): Record<string, string> {
    const errors: Record<string, string> = {};
    const seen = new Set<string>();
    const pattern = new RegExp(`^[a-z][a-z0-9_]{1,${limits.code - 1}}$`);

    if (rows.length === 0) {
        errors.outcomes = t('HasilSeleksi.settings.needOne');
    } else if (rows.length > limits.rows) {
        errors.outcomes = t('HasilSeleksi.settings.tooMany', [limits.rows]);
    }

    rows.forEach((row, n) => {
        const code = row.code.trim();
        if (!pattern.test(code)) {
            errors[`outcomes.${n}.code`] = t('HasilSeleksi.settings.codeInvalid', [limits.code]);
        } else if (seen.has(code)) {
            errors[`outcomes.${n}.code`] = t('HasilSeleksi.settings.codeTaken');
        }
        seen.add(code);

        const label = row.label.trim();
        if (label === '') {
            errors[`outcomes.${n}.label`] = t('HasilSeleksi.settings.labelRequired');
        } else if (label.length > limits.label) {
            errors[`outcomes.${n}.label`] = t('HasilSeleksi.settings.labelTooLong', [limits.label]);
        }
    });

    if (note.trim().length > limits.note) {
        errors.resultNote = t('HasilSeleksi.settings.noteTooLong', [limits.note]);
    }

    return errors;
}
