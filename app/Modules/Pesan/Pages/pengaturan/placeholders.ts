/**
 * Browser mirror of Modules\Pesan\Libraries\Placeholders (D-158) for the live preview on Templat Pesan: the
 * same `{key}` pattern, unknown keys stay as written, missing values become "-". The server stays the judge:
 * it refuses unknown keys when the template is saved.
 */
const PATTERN = /\{([a-z_]+)\}/g;

/** Placeholders used in a body, in order of first use. */
export function usedPlaceholders(body: string): string[] {
    const seen: string[] = [];

    for (const match of body.matchAll(PATTERN)) {
        const key = match[1] ?? '';
        if (!seen.includes(key)) {
            seen.push(key);
        }
    }

    return seen;
}

/** Placeholders in the body that are not in `allowed`. */
export function unknownPlaceholders(body: string, allowed: string[]): string[] {
    return usedPlaceholders(body).filter((key) => !allowed.includes(key));
}

/** The body with every allowed placeholder replaced by its value ("-" when empty). */
export function renderTemplate(body: string, values: Record<string, string>, allowed: string[]): string {
    return body.replace(PATTERN, (match, key: string) => {
        if (!allowed.includes(key)) {
            return match;
        }
        const value = (values[key] ?? '').trim();

        return value === '' ? '-' : value;
    });
}

/** Inserts `text` at the selection of a textarea value; returns the new value and the cursor position after it. */
export function insertAt(value: string, start: number, end: number, text: string): { value: string; cursor: number } {
    const from = Math.max(0, Math.min(start, value.length));
    const to = Math.max(from, Math.min(end, value.length));

    return { value: value.slice(0, from) + text + value.slice(to), cursor: from + text.length };
}
