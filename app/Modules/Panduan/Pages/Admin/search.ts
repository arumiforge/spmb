/** Search helpers of the staff guide list (Panduan/Admin/Index). */

/** How many characters of a matching section the search result shows. */
const EXCERPT = 180;

/**
 * A short part of the section text around the first word that matches, so the reader sees why it matched.
 */
export function excerpt(text: string, words: string[], length = EXCERPT): string {
    if (text.length <= length) {
        return text;
    }

    // Indonesian text has no accents, so lower case finds the (normalised) words well enough.
    const lower = text.toLowerCase();
    const found = words.map((word) => lower.indexOf(word)).filter((at) => at >= 0);
    const first = found.length > 0 ? Math.min(...found) : 0;
    const start = first > length / 3 ? text.lastIndexOf(' ', first - length / 3) + 1 : 0;
    let end = Math.min(text.length, start + length);
    if (end < text.length) {
        const space = text.lastIndexOf(' ', end);
        end = space > start ? space : end;
    }

    return `${start > 0 ? '… ' : ''}${text.slice(start, end).trim()}${end < text.length ? ' …' : ''}`;
}
