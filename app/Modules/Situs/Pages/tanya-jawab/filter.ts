import { htmlToText, matchesAll, searchText } from '@/lib/page-search';

import type { QuestionTopic } from '../situs/types';

/** Searchable text of every question (question + answer), built once per page. */
export interface QuestionIndex {
    slug: string;
    items: { id: string; text: string }[];
}

export function indexQuestions(topics: QuestionTopic[]): QuestionIndex[] {
    return topics.map((topic) => ({
        slug: topic.slug,
        items: topic.items.map((item) => ({ id: item.id, text: searchText(item.question, htmlToText(item.html)) })),
    }));
}

export interface QuestionFilter {
    /** Ids of the questions that match. */
    items: Set<string>;
    /** Slugs of the topics with at least one match. */
    topics: Set<string>;
    count: number;
}

/** Questions whose question or answer holds every word; a topic without a match hides (D-097). */
export function filterQuestions(index: QuestionIndex[], words: string[]): QuestionFilter {
    const items = new Set<string>();
    const topics = new Set<string>();

    for (const topic of index) {
        for (const item of topic.items) {
            if (matchesAll(item.text, words)) {
                items.add(item.id);
                topics.add(topic.slug);
            }
        }
    }

    return { items, topics, count: items.size };
}
