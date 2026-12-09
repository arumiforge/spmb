import { describe, expect, it } from 'vitest';

import { startsOpen, worstStatus } from './server-status';

const row = (status: string) => ({ label: status, value: '1', status, hint: null });

describe('server checks', () => {
    it('takes the worst status of a section', () => {
        expect(worstStatus([row('ok'), row('info')])).toBe('ok');
        expect(worstStatus([row('ok'), row('warn')])).toBe('warn');
        expect(worstStatus([row('warn'), row('bad')])).toBe('bad');
    });

    it('folds the extension list only while it is all fine', () => {
        expect(startsOpen({ key: 'extensions', rows: [row('ok')] })).toBe(false);
        expect(startsOpen({ key: 'extensions', rows: [row('bad')] })).toBe(true);
        expect(startsOpen({ key: 'php', rows: [row('ok')] })).toBe(true);
    });
});
