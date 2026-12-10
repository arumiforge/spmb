/**
 * In-page search of the public Tanya Jawab and guide pages (D-097): pure helpers, safe on the server.
 *
 * Text and query go through the same `normalise()`: lower case, accents and Arabic vowel marks removed, Arabic
 * letter forms unified, punctuation treated as a space and spaces collapsed. A part of the page matches when its
 * text contains every word of the query, in any order.
 */

/** Arabic tatweel (kashida), a stretching stroke with no meaning for search. */
const TATWEEL = /\u0640/g;
/** Combining marks: Latin accents after NFKD, Arabic harakat, shadda, sukun, superscript alef, Quranic marks. */
const MARKS = /\p{M}/gu;
/** Punctuation and symbols become spaces, so "e-mail" and "e mail" find each other. */
const PUNCTUATION = /[\p{P}\p{S}]/gu;
/** Arabic-Indic and Persian digits as Western digits (D-109 shows Western digits). */
const DIGITS = /[\u0660-\u0669\u06F0-\u06F9]/g;

function normaliseChars(text: string): string {
    return text
        .toLowerCase()
        .normalize('NFKD')
        .replace(MARKS, '')
        .replace(TATWEEL, '')
        .replace(DIGITS, (digit) => String((digit.charCodeAt(0) - 0x0660) % 0x90))
        .replace(/\u0649/g, '\u064A') // alef maqsura as ya
        .replace(/\u0629/g, '\u0647') // ta marbuta as ha
        .replace(PUNCTUATION, ' ');
}

/** Text as the search compares it: "Biaya  Pendaftaran?" and "biaya pendaftaran" are the same. */
export function normalise(text: string): string {
    return normaliseChars(text).replace(/\s+/g, ' ').trim();
}

/** The words of a query, normalised; an empty or blank query has none (and matches everything). */
export function queryWords(query: string): string[] {
    const text = normalise(query);

    return text === '' ? [] : Array.from(new Set(text.split(' ')));
}

/** True when the normalised text contains all the words (true for no words). */
export function matchesAll(normalisedText: string, words: string[]): boolean {
    return words.every((word) => normalisedText.includes(word));
}

const ENTITIES: Record<string, string> = { amp: '&', lt: '<', gt: '>', quot: '"', apos: "'", nbsp: ' ' };

/** Visible text of server HTML (answers, guide sections) without a DOM: tags become spaces, entities decoded. */
export function htmlToText(html: string): string {
    return html
        .replace(/<(script|style)[^>]*>[\s\S]*?<\/\1>/gi, ' ')
        .replace(/<[^>]*>/g, ' ')
        .replace(/&(#x[0-9a-f]+|#\d+|[a-z]+);/gi, (entity, code: string) => {
            if (code[0] === '#') {
                const value =
                    code[1] === 'x' || code[1] === 'X' ? parseInt(code.slice(2), 16) : parseInt(code.slice(1), 10);

                return Number.isFinite(value) && value > 0 && value <= 0x10ffff ? String.fromCodePoint(value) : ' ';
            }

            return ENTITIES[code.toLowerCase()] ?? entity;
        })
        .replace(/\s+/g, ' ')
        .trim();
}

/** Text that is searched for a part made of several pieces (title, plain text, HTML). */
export function searchText(...parts: Array<string | null | undefined>): string {
    return normalise(parts.filter(Boolean).join(' '));
}

export interface Segment {
    text: string;
    match: boolean;
}

/**
 * Splits a title into plain and matching pieces for `<mark>`, using the same normalisation as the search, so
 * "Pendaftaran" is marked for the query "pendaftaran" and "مدرسة" for "مدرسه". Without words: one plain piece.
 */
export function highlight(text: string, words: string[]): Segment[] {
    if (words.length === 0 || text === '') {
        return [{ text, match: false }];
    }

    // Normalise character by character and remember which character each folded one came from.
    const chars = Array.from(text);
    const folded = chars.map((char) => normaliseChars(char));
    const flat = folded.join('');
    const origin = folded.flatMap((piece, index) => Array.from({ length: piece.length }, () => index));
    const marked = chars.map(() => false);

    for (const word of words) {
        for (let at = flat.indexOf(word); at !== -1; at = flat.indexOf(word, at + 1)) {
            const first = origin[at] ?? 0;
            let last = origin[at + word.length - 1] ?? first;
            // Marks that fold to nothing (Arabic harakat) stay inside the highlight.
            while (folded[last + 1] === '') {
                last++;
            }
            marked.fill(true, first, last + 1);
        }
    }

    const segments: Segment[] = [];

    chars.forEach((char, index) => {
        const match = marked[index] ?? false;
        const previous = segments[segments.length - 1];

        if (previous && previous.match === match) {
            previous.text += char;
        } else {
            segments.push({ text: char, match });
        }
    });

    return segments;
}
