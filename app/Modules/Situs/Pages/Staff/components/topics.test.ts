import { describe, expect, it } from 'vitest';

import { groupByTopic, moveTopic, reorderTopic } from './topics';
import type { SiteQnaItemData } from './types';

const item = (id: number, topic: string) => ({ id, topic }) as SiteQnaItemData;
const topics = groupByTopic([item(1, 'Biaya'), item(2, 'Jadwal'), item(3, 'Biaya')]);

describe('topics of the questions page', () => {
    it('groups by topic in the order of first appearance', () => {
        expect(topics.map((topic) => [topic.name, topic.items.map((row) => row.id)])).toEqual([
            ['Biaya', [1, 3]],
            ['Jadwal', [2]],
        ]);
    });

    it('moves a whole topic', () => {
        expect(moveTopic(topics, 0, 1)).toEqual([2, 1, 3]);
        expect(moveTopic(topics, 1, -1)).toEqual([2, 1, 3]);
    });

    it('orders the questions of one topic and keeps the rest', () => {
        expect(reorderTopic(topics, 'Biaya', [3, 1])).toEqual([3, 1, 2]);
    });
});
