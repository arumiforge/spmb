/** One row of an interview list as the server sends it (Services\InterviewLists::rows()). */
export interface ListRow {
    id: number;
    label: string;
    /** Whole Rupiah as digits, or null (income bands only). */
    min: string | null;
    max: string | null;
    active: boolean;
    /** Interviews that use this row. */
    used: number;
}

export interface InterviewList {
    key: 'pekerjaan' | 'pendidikan' | 'penghasilan';
    title: string;
    help: string;
    hasAmounts: boolean;
    rows: ListRow[];
}

export interface ListLimits {
    label: number;
    rows: number;
    amount: number;
}

/** A row being edited: `key` is stable for React and sorting; new rows have no id yet. */
export interface EditRow {
    key: string;
    id: number | null;
    label: string;
    min: string;
    max: string;
    active: boolean;
    used: number;
}

type Translate = (key: string, replacements?: Array<string | number>) => string;

let sequence = 0;

export function editRows(rows: ListRow[]): EditRow[] {
    return rows.map((row) => ({
        key: `ada-${row.id}`,
        id: row.id,
        label: row.label,
        min: row.min ?? '',
        max: row.max ?? '',
        active: row.active,
        used: row.used,
    }));
}

export function newRow(): EditRow {
    return { key: `baru-${++sequence}`, id: null, label: '', min: '', max: '', active: true, used: 0 };
}

/** Whole Rupiah from "2500000", "2.500.000" or "Rp 2.500.000"; null when it is not a plain amount. */
function amount(value: string): number | null {
    const plain = value
        .trim()
        .replace(/^rp\.?/i, '')
        .replace(/[ .]/g, '');
    return plain !== '' && /^\d{1,15}$/.test(plain) ? Number(plain) : null;
}

/** Same checks as Services\InterviewLists::check(); keys rows.<n>.<field> and rows. */
export function checkRows(
    rows: EditRow[],
    hasAmounts: boolean,
    limits: ListLimits,
    t: Translate,
): Record<string, string> {
    const errors: Record<string, string> = {};
    const seen = new Set<string>();

    if (rows.length > limits.rows) errors.rows = t('Wawancara.settings.tooMany', [limits.rows]);

    rows.forEach((row, n) => {
        const label = row.label.trim().replace(/\s+/g, ' ');
        if (label === '') errors[`rows.${n}.label`] = t('Wawancara.settings.labelRequired');
        else if (label.length > limits.label)
            errors[`rows.${n}.label`] = t('Wawancara.settings.labelTooLong', [limits.label]);
        else if (seen.has(label.toLowerCase())) errors[`rows.${n}.label`] = t('Wawancara.settings.labelTaken');
        seen.add(label.toLowerCase());

        if (!hasAmounts) return;
        const bounds: Record<'min' | 'max', number | null> = { min: null, max: null };
        for (const bound of ['min', 'max'] as const) {
            if (row[bound].trim() === '') continue;
            const value = amount(row[bound]);
            if (value === null || value > limits.amount)
                errors[`rows.${n}.${bound}`] = t('Wawancara.settings.amountInvalid');
            else bounds[bound] = value;
        }
        if (bounds.min !== null && bounds.max !== null && bounds.min > bounds.max) {
            errors[`rows.${n}.max`] = t('Wawancara.settings.rangeInvalid');
        }
    });

    return errors;
}

/** What is posted for one list, in display order (the order is the sort order). */
export function rowsPayload(rows: EditRow[], hasAmounts: boolean): Array<Record<string, string>> {
    return rows.map((row) => ({
        ...(row.id === null ? {} : { id: String(row.id) }),
        label: row.label.trim().replace(/\s+/g, ' '),
        ...(hasAmounts ? { min: row.min.trim(), max: row.max.trim() } : {}),
        active: row.active ? '1' : '0',
    }));
}
