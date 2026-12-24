import type { SiteQnaItemData } from './types';

export interface Topic {
    name: string;
    items: SiteQnaItemData[];
}

/** Questions grouped by topic, topics in the order they first appear: the same as the public page. */
export function groupByTopic(items: readonly SiteQnaItemData[]): Topic[] {
    const topics = new Map<string, SiteQnaItemData[]>();

    for (const item of items) {
        const known = topics.get(item.topic);
        if (known) {
            known.push(item);
        } else {
            topics.set(item.topic, [item]);
        }
    }

    return [...topics].map(([name, rows]) => ({ name, items: rows }));
}

/** Every question id from top to bottom after moving the topic at `index` one place up (-1) or down (1). */
export function moveTopic(topics: readonly Topic[], index: number, step: -1 | 1): number[] {
    const next = [...topics];
    const [moved] = next.splice(index, 1);
    if (moved) {
        next.splice(index + step, 0, moved);
    }

    return next.flatMap((topic) => topic.items.map((item) => item.id));
}

/** Every question id from top to bottom, with the questions of one topic in the order of `ids`. */
export function reorderTopic(topics: readonly Topic[], name: string, ids: readonly number[]): number[] {
    return topics.flatMap((topic) => (topic.name === name ? [...ids] : topic.items.map((item) => item.id)));
}
