/** A row of an ordered list inside a form. `uid` names the row in the browser only; it is not saved. */
export interface FormRow {
    uid: string;
}

let added = 0;

/** A name no other row of this visit has. */
export function newUid(): string {
    added += 1;

    return `baris-${added}`;
}

export function withUids<T extends object>(rows: readonly T[]): (T & FormRow)[] {
    return rows.map((row) => ({ ...row, uid: newUid() }));
}

export function withoutUid<T extends FormRow>({ uid: _uid, ...row }: T): Omit<T, 'uid'> {
    return row;
}

/** Which row went where: turns the new order of the list into one move of the form's rows; null when nothing moved. */
export function movedRow(before: readonly string[], after: readonly string[]): { from: number; to: number } | null {
    const first = before.findIndex((uid, index) => uid !== after[index]);
    if (first === -1) {
        return null;
    }

    let last = before.length - 1;
    while (last > first && before[last] === after[last]) {
        last -= 1;
    }

    return before[first + 1] === after[first] && before[first] === after[last]
        ? { from: first, to: last }
        : { from: last, to: first };
}

/** The same rows in the same order with the same content, whatever their browser names are. */
export function sameRows(a: readonly object[], b: readonly object[]): boolean {
    const plain = (rows: readonly object[]) =>
        JSON.stringify(rows.map((row) => sorted({ ...row, uid: undefined } as Record<string, unknown>)));

    return plain(a) === plain(b);
}

function sorted(value: unknown): unknown {
    if (value === null || typeof value !== 'object') {
        return value;
    }

    return Object.fromEntries(
        Object.entries(value)
            .sort(([a], [b]) => a.localeCompare(b))
            .map(([key, inner]) => [key, sorted(inner)]),
    );
}
