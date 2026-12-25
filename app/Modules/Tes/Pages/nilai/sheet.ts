import type { SheetCell, SheetComponent, SheetRow } from './types';

/**
 * What staff typed and did not save yet, by box ("<registration>.values.<component>" or "<registration>.note"). Only
 * typed boxes are in here, so values someone else saved meanwhile are shown and never sent back.
 */
export type Edits = Record<string, string>;

/** The body of a save: only the changed boxes. */
export type RowsPayload = Record<string, { values?: Record<string, string>; note?: string }>;

/** Key of a value box; the server's error key is "rows." and this. */
export const cellKey = (registrationId: number, componentId: number): string =>
    `${registrationId}.values.${componentId}`;

/** Key of an applicant's note. */
export const noteKey = (registrationId: number): string => `${registrationId}.note`;

/** Staff may type here: the applicant came and the value is empty or still a draft. */
export function isEditable(row: SheetRow, cell: SheetCell | undefined): boolean {
    return row.canEnter && (cell === undefined || cell.status === null || cell.status === 'draft');
}

/** A typed value as the server would store and show it: "080.50" becomes "80,5". Anything unreadable stays as typed. */
export function normalise(component: SheetComponent, typed: string): string {
    const text = typed.trim();

    if (component.kind === 'grade' || !/^-?\d{1,6}(?:[.,]\d{1,2})?$/.test(text)) {
        return text;
    }

    return String(Number(text.replace(',', '.'))).replace('.', ',');
}

/** The boxes that differ from what is stored, as the server reads them, and how many there are. */
export function changes(
    rows: SheetRow[],
    components: SheetComponent[],
    edits: Edits,
): { payload: RowsPayload; count: number } {
    const payload: RowsPayload = {};
    let count = 0;

    for (const row of rows) {
        const values: Record<string, string> = {};

        for (const component of components) {
            const typed = edits[cellKey(row.id, component.id)];
            const cell = row.cells[component.id];

            if (typed !== undefined && isEditable(row, cell) && normalise(component, typed) !== (cell?.value ?? '')) {
                values[component.id] = typed.trim();
                count++;
            }
        }

        const note = edits[noteKey(row.id)]?.trim();
        const noteChanged = note !== undefined && row.canEnter && !row.noteLocked && note !== row.note;

        if (noteChanged) {
            count++;
        }

        if (noteChanged || Object.keys(values).length > 0) {
            payload[row.id] = {
                ...(Object.keys(values).length > 0 ? { values } : {}),
                ...(noteChanged ? { note } : {}),
            };
        }
    }

    return { payload, count };
}

/** The value box Enter goes to: the next participant's in this column, then the top of the next column. */
export function nextCell(
    rows: SheetRow[],
    components: SheetComponent[],
    from: { row: number; column: number },
): string | null {
    for (let column = from.column; column < components.length; column++) {
        const component = components[column]!;

        for (const row of column === from.column ? rows.slice(from.row + 1) : rows) {
            if (isEditable(row, row.cells[component.id])) {
                return cellKey(row.id, component.id);
            }
        }
    }

    return null;
}

/** The note box Enter goes to from a note. */
export function nextNote(rows: SheetRow[], from: number): string | null {
    const row = rows.slice(from + 1).find((candidate) => candidate.canEnter && !candidate.noteLocked);

    return row ? noteKey(row.id) : null;
}

/** Messages about applicants who are no longer on the sheet, which have no box to stand under. */
export function lostErrors(errors: Record<string, string>, rows: SheetRow[]): string[] {
    const shown = new Set(rows.map((row) => String(row.id)));
    const lost = Object.entries(errors).filter(([key]) => {
        const [head, id] = key.split('.');

        return head === 'rows' && id !== undefined && !shown.has(id);
    });

    return [...new Set(lost.map(([, message]) => message))];
}
