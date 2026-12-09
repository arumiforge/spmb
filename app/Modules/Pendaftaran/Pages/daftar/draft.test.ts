import { describe, expect, it } from 'vitest';

import { DRAFT_KEY, DRAFT_MAX_AGE, clearDraft, draftValues, hasContent, loadDraft, saveDraft } from './draft';

function memoryStorage(): Storage {
    const data = new Map<string, string>();

    return {
        get length() {
            return data.size;
        },
        clear: () => data.clear(),
        getItem: (key) => data.get(key) ?? null,
        key: (index) => [...data.keys()][index] ?? null,
        removeItem: (key) => void data.delete(key),
        setItem: (key, value) => void data.set(key, String(value)),
    };
}

const throwing = {
    getItem: () => {
        throw new Error('blocked');
    },
    setItem: () => {
        throw new Error('blocked');
    },
    removeItem: () => {
        throw new Error('blocked');
    },
} as unknown as Storage;

const now = Date.UTC(2027, 0, 10);

describe('browser draft', () => {
    it('saves typed values with version, time, step and class, and reads them back', () => {
        const storage = memoryStorage();
        saveDraft(
            storage,
            { step: 'ortu', classId: '2', values: { full_name: 'Ani', class_type_id: '2', website: 'spam' } },
            now,
        );

        const raw = JSON.parse(storage.getItem(DRAFT_KEY) ?? '{}');
        expect(raw).toMatchObject({ version: 1, savedAt: now, step: 'ortu', classId: '2' });
        expect(raw.values).toEqual({ full_name: 'Ani', class_type_id: '2' });

        expect(loadDraft(storage, ['1', '2'], now + 1000)).toMatchObject({
            step: 'ortu',
            classId: '2',
            values: { full_name: 'Ani', class_type_id: '2' },
        });
    });

    it('ignores drafts older than 7 days, of another version, broken, or for a class that is gone', () => {
        const storage = memoryStorage();
        saveDraft(storage, { step: 'identitas', classId: '2', values: { full_name: 'Ani' } }, now);

        expect(loadDraft(storage, ['1', '2'], now + DRAFT_MAX_AGE + 1)).toBeNull();
        expect(loadDraft(storage, ['1'], now)).toBeNull();

        storage.setItem(
            DRAFT_KEY,
            JSON.stringify({ version: 2, savedAt: now, step: 'class', classId: '', values: {} }),
        );
        expect(loadDraft(storage, ['1'], now)).toBeNull();

        storage.setItem(DRAFT_KEY, '{not json');
        expect(loadDraft(storage, ['1'], now)).toBeNull();
    });

    it('falls back to the class screen for an unknown step and keeps only string values', () => {
        const storage = memoryStorage();
        storage.setItem(
            DRAFT_KEY,
            JSON.stringify({
                version: 1,
                savedAt: now,
                step: 'hacked',
                classId: '',
                values: { a: 'x', b: 3, statements: 'y' },
            }),
        );

        expect(loadDraft(storage, ['1'], now)).toEqual({
            version: 1,
            savedAt: now,
            step: 'class',
            classId: '',
            values: { a: 'x', class_type_id: '' },
        });
    });

    it('never throws when the browser blocks storage', () => {
        expect(saveDraft(throwing, { step: 'class', classId: '', values: {} }, now)).toBe(false);
        expect(loadDraft(throwing, [], now)).toBeNull();
        expect(() => clearDraft(throwing)).not.toThrow();
        expect(saveDraft(null, { step: 'class', classId: '', values: {} })).toBe(false);
        expect(loadDraft(null, [])).toBeNull();
    });

    it('clears the draft', () => {
        const storage = memoryStorage();
        saveDraft(storage, { step: 'class', classId: '', values: { full_name: 'Ani' } }, now);
        clearDraft(storage);

        expect(storage.getItem(DRAFT_KEY)).toBeNull();
    });

    it('tells a draft worth keeping from an untouched form', () => {
        const defaults = { has_guardian: '0', full_name: '' };

        expect(hasContent({ has_guardian: '0', full_name: ' ' }, defaults)).toBe(false);
        expect(hasContent({ has_guardian: '1', full_name: '' }, defaults)).toBe(true);
        expect(hasContent({ full_name: 'Ani' })).toBe(true);
        expect(draftValues({ website: 'x', statements: [1], a: 'b', file: new Blob() })).toEqual({ a: 'b' });
    });
});
