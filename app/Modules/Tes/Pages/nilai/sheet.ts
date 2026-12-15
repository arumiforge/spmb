import { z } from 'zod';

import type { SheetCell, SheetComponent, SheetRow } from './types';

export type Translate = (
    key: string,
    replacements?: Record<string, string | number> | Array<string | number>,
) => string;

/** Key of one box: "<registration id>.<component id>" (the server's error key is "rows." + this). */
export const cellKey = (registrationId: number, componentId: number): string => `${registrationId}.${componentId}`;

/** Key of a participant's note box. */
export const noteKey = (registrationId: number): string => `${registrationId}.note`;

const SCORE = /^-?\d{1,6}(?:[.,]\d{1,2})?$/;

/** "87,50" → 87.5; null when not a number with at most two decimals. */
export function parseScore(value: string): number | null {
    const text = value.trim();

    return SCORE.test(text) ? Number(text.replace(',', '.')) : null;
}

/**
 * Rule of one box, the same as Services\ScoreEntry::checkValue() on the server: empty is allowed (it clears a
 * draft); a score is a number with at most two decimals within min…max; a grade is one of the options (any
 * letter case).
 */
export function cellSchema(component: SheetComponent, t: Translate) {
    if (component.kind === 'score') {
        const min = Number(component.min);
        const max = Number(component.max);

        return z
            .string()
            .trim()
            .refine(
                (value) => {
                    if (value === '') return true;
                    const score = parseScore(value);
                    return score !== null && score >= min && score <= max;
                },
                t('TesNilai.errScore', [component.min, component.max]),
            );
    }

    const options = component.options.map((option) => option.toLowerCase());

    return z
        .string()
        .trim()
        .refine(
            (value) => value === '' || options.includes(value.toLowerCase()),
            t('TesNilai.errGrade', [component.options.join(', ')]),
        );
}

/** The error of a box, or null. */
export function checkCell(component: SheetComponent, value: string, t: Translate): string | null {
    const result = cellSchema(component, t).safeParse(value);

    return result.success ? null : (result.error.issues[0]?.message ?? null);
}

/** A value as the server stores it, for comparing: "87,50" → "87.5", "b" → "B"; anything unreadable as is. */
export function normalise(component: SheetComponent, value: string): string {
    const text = value.trim();

    if (text === '') return '';

    if (component.kind === 'score') {
        const score = parseScore(text);
        return score === null ? text : String(score);
    }

    return component.options.find((option) => option.toLowerCase() === text.toLowerCase()) ?? text;
}

/** Whether staff may type in this box (participant came, the result is still a draft or empty). */
export function isEditable(row: SheetRow, cell: SheetCell | undefined, sheetEditable = true): boolean {
    return (
        sheetEditable && row.canEnter && (cell?.status ?? null) !== 'approved' && (cell?.status ?? null) !== 'published'
    );
}

/** The values typed on the page, starting from what is stored. */
export interface SheetState {
    values: Record<string, string>;
    notes: Record<string, string>;
}

export function initialState(rows: SheetRow[], components: SheetComponent[]): SheetState {
    const values: Record<string, string> = {};
    const notes: Record<string, string> = {};

    for (const row of rows) {
        for (const component of components) {
            values[cellKey(row.id, component.id)] = row.cells[String(component.id)]?.value ?? '';
        }
        notes[String(row.id)] = row.note;
    }

    return { values, notes };
}

/** One box as posted: `{score: '87.5'}` or `{grade: 'A'}`. */
export type CellValue = Partial<Record<'score' | 'grade', string>>;

export type RowsPayload = Record<string, Record<string, CellValue | string>>;

/**
 * The changed values only, as `rows[<registration id>][<component id>] = {score|grade: value}` and
 * `rows[<registration id>].note`, plus how many boxes changed.
 */
export function changes(
    rows: SheetRow[],
    components: SheetComponent[],
    state: SheetState,
    sheetEditable = true,
): { payload: RowsPayload; count: number } {
    const payload: RowsPayload = {};
    let count = 0;

    for (const row of rows) {
        const out: Record<string, CellValue | string> = {};

        for (const component of components) {
            const cell = row.cells[String(component.id)];
            if (!isEditable(row, cell, sheetEditable)) continue;
            const typed = state.values[cellKey(row.id, component.id)] ?? '';
            if (normalise(component, typed) === normalise(component, cell?.value ?? '')) continue;
            out[String(component.id)] = { [component.kind]: typed.trim() };
            count++;
        }

        const note = (state.notes[String(row.id)] ?? '').trim();
        if (sheetEditable && row.canEnter && !row.noteLocked && note !== row.note.trim()) {
            out.note = note;
            count++;
        }

        if (Object.keys(out).length > 0) payload[String(row.id)] = out;
    }

    return { payload, count };
}

/** Client errors of every changed box, keyed like the server's ("rows.<reg>.<comp>"). */
export function payloadErrors(
    payload: RowsPayload,
    components: SheetComponent[],
    t: Translate,
    noteMax: number,
): Record<string, string> {
    const byId = new Map(components.map((component) => [String(component.id), component]));
    const errors: Record<string, string> = {};

    for (const [reg, values] of Object.entries(payload)) {
        for (const [key, value] of Object.entries(values)) {
            if (key === 'note') {
                if (typeof value === 'string' && value.length > noteMax) {
                    errors[`rows.${reg}.note`] = t('TesNilai.errNote', [noteMax]);
                }
                continue;
            }
            const component = byId.get(key);
            const text = typeof value === 'string' ? value : (Object.values(value)[0] ?? '');
            const error = component ? checkCell(component, text, t) : null;
            if (error) errors[`rows.${reg}.${key}`] = error;
        }
    }

    return errors;
}

/**
 * Where Enter goes from a box: the next editable box below in the same column, then the top of the next
 * column. Null at the very end.
 */
export function nextDown(
    rows: SheetRow[],
    components: SheetComponent[],
    from: { row: number; column: number },
    sheetEditable = true,
): string | null {
    for (let column = from.column; column < components.length; column++) {
        const component = components[column]!;
        const start = column === from.column ? from.row + 1 : 0;

        for (let index = start; index < rows.length; index++) {
            const row = rows[index]!;
            if (isEditable(row, row.cells[String(component.id)], sheetEditable)) {
                return cellKey(row.id, component.id);
            }
        }
    }

    return null;
}
