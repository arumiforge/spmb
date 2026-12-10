import { htmlToText, matchesAll, searchText } from '@/lib/page-search';

import type { GuideSection } from './types';

/** Searchable text of every section (title + visible text of its HTML), built once per page. */
export interface SectionIndex {
    id: string;
    text: string;
}

export function indexSections(sections: GuideSection[]): SectionIndex[] {
    return sections.map((section) => ({ id: section.id, text: searchText(section.title, htmlToText(section.html)) }));
}

/** Ids of the sections whose title or text holds every word (all of them for no words, D-097). */
export function filterSections(index: SectionIndex[], words: string[]): Set<string> {
    return new Set(index.filter((section) => matchesAll(section.text, words)).map((section) => section.id));
}

/**
 * "Masih bingung? Hubungi panitia di {0}." split around the placeholder, so the page can put a link in the
 * middle. Without a placeholder the link goes at the end.
 */
export function splitAround(text: string, placeholder = '{0}'): [string, string] {
    const at = text.indexOf(placeholder);

    return at === -1 ? [`${text} `, ''] : [text.slice(0, at), text.slice(at + placeholder.length)];
}
