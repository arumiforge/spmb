import { describe, expect, it } from 'vitest';

import type { TFunction } from '@/lib/i18n';

import { announcementSchema, EVERY_WAVE, toPost } from './form-schema';
import type { LocaleCode } from './types';

const t = ((key: string) => key) as TFunction;
const values = {
    kind: 'general' as const,
    wave_id: EVERY_WAVE,
    publish_at: '',
    title: { id: 'Judul', en: '' },
    body: { id: 'Isi', en: '' },
};
const errors = (input: unknown, locales: LocaleCode[] = ['id', 'en']) => {
    const result = announcementSchema(t, locales, { title: 10, body: 20 }).safeParse(input);

    return result.success
        ? {}
        : Object.fromEntries(result.error.issues.map((issue) => [issue.path.join('.'), issue.message]));
};

describe('announcementSchema', () => {
    it('needs the Indonesian text only', () => {
        expect(errors(values)).toEqual({});
        expect(errors({ ...values, title: { id: '  ', en: 'Title' }, body: { id: '' } })).toEqual({
            'title.id': 'Pengumuman.form.titleRequired',
            'body.id': 'Pengumuman.form.bodyRequired',
        });
    });

    it('limits every language and counts letters, not code units', () => {
        expect(errors({ ...values, title: { id: '🙂'.repeat(10), en: 'x'.repeat(11) } })).toEqual({
            'title.en': 'Pengumuman.form.tooLong',
        });
        expect(errors({ ...values, title: { id: 'Judul' }, body: { id: 'Isi' } }, ['id'])).toEqual({});
    });

    it('accepts an empty or complete publish time', () => {
        expect(errors({ ...values, publish_at: '2027-02-01T08:00' })).toEqual({});
        expect(errors({ ...values, publish_at: '2027-02-01' })).toEqual({
            publish_at: 'Pengumuman.form.publishAtInvalid',
        });
    });
});

it('sends an empty wave for "every wave"', () => {
    expect(toPost(values).wave_id).toBe('');
    expect(toPost({ ...values, wave_id: '3' }).wave_id).toBe('3');
});
