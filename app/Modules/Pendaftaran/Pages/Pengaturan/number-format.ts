/**
 * Registration number format (D-117): a TypeScript port of Modules\Pendaftaran\Services\RegistrationNumber
 * (format, maxSequence, isValidFormat) for the live preview on the settings page. Keep both in step; the
 * server still checks the format when the page is saved.
 *
 * Tokens: {YEAR} first year (2027), {YY} its last two digits, {G} wave number, {K} class code,
 * {NNN} / {000} the zero-padded sequence (as many digits as letters), {ACAK} / {ACAK:n} n random characters.
 */

/** Characters of the random part: no look-alikes (O, I, L, 0, 1). */
export const RANDOM_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

/** Token buttons on the settings page; their text is in Pendaftaran.registrationSettings.tokens. */
export const TOKENS = ['YEAR', 'YY', 'G', 'K', 'NNN', 'ACAK:3'] as const;

/** Length of {ACAK} without a number. */
export const RANDOM_DEFAULT_LENGTH = 4;

/** Share of the sequence after which staff are warned (RegistrationNumber::WARNING_SHARE). */
export const WARNING_SHARE = 0.9;

/** Longest number the column takes. */
export const MAX_LENGTH = 30;

const FORMAT_PATTERN = /^(?:[A-Za-z0-9./_-]|\{YEAR\}|\{YY\}|\{G\}|\{K\}|\{0+\}|\{N+\}|\{ACAK(?::[1-5])?\})+$/;
const SEQUENCE_TOKEN = /\{(0+|N+)\}/g;
const RANDOM_TOKEN = /\{ACAK(?::[1-5])?\}/g;
const TOKEN = /\{(YEAR|YY|G|K|0+|N+|ACAK(?::([1-5]))?)\}/g;

export type FormatProblem = 'empty' | 'chars' | 'sequence' | 'digits' | 'random' | 'wave' | 'class' | 'length';

/** Random characters for the preview: fixed, so the example does not change on every key press. */
export const previewRandom = (length: number): string => 'K7QM5'.slice(0, Math.max(1, Math.min(5, length)));

function count(value: string, pattern: RegExp): number {
    return value.match(pattern)?.length ?? 0;
}

function occurrences(value: string, needle: string): number {
    return value.split(needle).length - 1;
}

/** The largest sequence the format holds: 999 for {NNN}, 9999 for {0000}; 0 without a sequence token. */
export function maxSequence(format: string): number {
    const match = /\{(0+|N+)\}/.exec(format);

    return match?.[1] ? Number('9'.repeat(Math.min(9, match[1].length))) : 0;
}

/** Applies the format (RegistrationNumber::format). */
export function formatNumber(
    format: string,
    academicYear: string,
    sequence: number,
    waveNumber = 1,
    classCode = 1,
    random: (length: number) => string = previewRandom,
): string {
    const year = String(Number.parseInt(academicYear.slice(0, 4), 10) || 0);

    return format.replace(TOKEN, (_match, token: string, length?: string) => {
        if (token === 'YEAR') return year;
        if (token === 'YY') return year.slice(-2);
        if (token === 'G') return String(waveNumber);
        if (token === 'K') return String(classCode);
        if (token.startsWith('ACAK')) return random(length ? Number(length) : RANDOM_DEFAULT_LENGTH);

        return String(sequence).padStart(token.length, '0');
    });
}

/** The first rule the format breaks, in the order of RegistrationNumber::isValidFormat, or null when valid. */
export function formatProblem(format: string): FormatProblem | null {
    if (format.trim() === '') return 'empty';
    if (!FORMAT_PATTERN.test(format)) return 'chars';
    if (count(format, SEQUENCE_TOKEN) !== 1) return 'sequence';
    if (count(format, RANDOM_TOKEN) > 1) return 'random';
    if (occurrences(format, '{G}') > 1) return 'wave';
    if (occurrences(format, '{K}') > 1) return 'class';
    if (maxSequence(format) <= 0 || /\{(0|N){10,}\}/.test(format)) return 'digits';

    const longest = formatNumber(format, '2027/2028', maxSequence(format), 9, 9, (n) => 'X'.repeat(n));

    return longest.length > MAX_LENGTH ? 'length' : null;
}

export function isValidFormat(format: string): boolean {
    return formatProblem(format) === null;
}

/** Inserts a token at the cursor (or replaces the selection); returns the new value and cursor position. */
export function insertToken(
    value: string,
    token: string,
    start: number,
    end = start,
): { value: string; cursor: number } {
    const from = Math.max(0, Math.min(start, value.length));
    const to = Math.max(from, Math.min(end, value.length));

    return { value: value.slice(0, from) + token + value.slice(to), cursor: from + token.length };
}

export interface NumberUsage {
    used: number;
    max: number;
    share: number;
    warning: boolean;
    full: boolean;
}
