import { describe, expect, it } from 'vitest';

import { cardSettingsSchema } from './settings-schema';

const t = (key: string, replacements: Array<string | number> = []) => [key, ...replacements].join(':');
const schema = cardSettingsSchema(t, { headerText: 80, footerNote: 150 });

describe('cardSettingsSchema', () => {
    it('accepts the defaults and an empty footer', () => {
        const result = schema.safeParse({ availableWhen: 'verified', headerText: ' Kartu Peserta ', footerNote: '' });

        expect(result.success).toBe(true);
        expect(result.data?.headerText).toBe('Kartu Peserta');
    });

    it('needs a known rule, a title and short texts', () => {
        const result = schema.safeParse({
            availableWhen: 'kapan-saja',
            headerText: ' ',
            footerNote: 'x'.repeat(151),
        });

        expect(result.error?.issues.map((issue) => [issue.path[0], issue.message])).toEqual([
            ['availableWhen', 'Kartu.availableWhenError'],
            ['headerText', 'Kartu.headerTextRequired'],
            ['footerNote', 'Kartu.tooLong:150'],
        ]);
        expect(
            schema.safeParse({ availableWhen: 'immediately', headerText: 'x'.repeat(81), footerNote: '' }).success,
        ).toBe(false);
    });
});
