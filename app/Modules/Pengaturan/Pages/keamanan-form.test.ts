import { describe, expect, it } from 'vitest';

import { keamananSchema, toggleValue } from './keamanan-form';

describe('Keamanan choices', () => {
    it('adds and removes a role once', () => {
        expect(toggleValue(['admin'], 'panitia', true)).toEqual(['admin', 'panitia']);
        expect(toggleValue(['admin', 'panitia'], 'panitia', true)).toEqual(['admin', 'panitia']);
        expect(toggleValue(['admin', 'panitia'], 'admin', false)).toEqual(['panitia']);
    });

    it('allows no role at all', () => {
        expect(keamananSchema.safeParse({ roles: [] }).success).toBe(true);
    });
});
