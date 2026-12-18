/**
 * Browser copy of NumberPattern::preview() (app/Modules/Pengaturan/Support/NumberPattern.php), so the example number
 * follows every key press. The server stays the judge: the page asks the preview endpoint to confirm.
 */
import type { NumberExample } from './types';

const FIXED_TOKENS = ['YEAR', 'YY', 'G', 'K'];
const PARTS = /\{([^{}]*)\}|[{}]|[^{}]+/gu;
const COUNTER = /^(0+|N+)$/;

/** The pattern filled with the example values; unknown codes stay as written. */
export function previewPattern(
    format: string,
    example: Pick<NumberExample, 'year' | 'wave' | 'class' | 'counter'>,
): string {
    let result = '';

    for (const match of format.matchAll(PARTS)) {
        const whole = match[0];

        if (whole === '{' || whole === '}' || !whole.startsWith('{')) {
            result += whole;
            continue;
        }

        const inner = match[1] ?? '';

        if (FIXED_TOKENS.includes(inner)) {
            result += tokenValue(inner, example);
        } else if (COUNTER.test(inner)) {
            result += String(example.counter).padStart(inner.length, '0');
        } else {
            result += whole;
        }
    }

    return result;
}

function tokenValue(token: string, example: Pick<NumberExample, 'year' | 'wave' | 'class'>): string {
    switch (token) {
        case 'YEAR':
            return String(example.year).padStart(4, '0');
        case 'YY':
            return String(example.year % 100).padStart(2, '0');
        case 'G':
            return String(example.wave);
        default:
            return String(example.class);
    }
}

/** Puts `token` into `value` at the selection [start, end) and returns the new value and caret position. */
export function insertAt(value: string, token: string, start: number, end: number): { value: string; caret: number } {
    const from = Math.max(0, Math.min(start, value.length));
    const to = Math.max(from, Math.min(end, value.length));

    return { value: value.slice(0, from) + token + value.slice(to), caret: from + token.length };
}
