import { describe, expect, it } from 'vitest';

import { idErrorMap } from '@/lib/zod-id';

import { codeSchema, codesText, initials, passwordSchema, plainKey } from './profil-text';

describe('Profil helpers', () => {
    it('accepts a 6-digit code, also with a space', () => {
        const schema = codeSchema('Kode terdiri dari 6 angka.');

        expect(schema.safeParse({ code: '123456' }).success).toBe(true);
        expect(schema.safeParse({ code: '123 456' }).success).toBe(true);
        expect(schema.safeParse({ code: '12345' }).error?.issues[0]?.message).toBe('Kode terdiri dari 6 angka.');
        expect(schema.safeParse({ code: '' }, { error: idErrorMap }).error?.issues[0]?.message).toBe('Wajib diisi.');
    });

    it('needs the password under the field name the server reports errors for', () => {
        expect(passwordSchema('regen_password').safeParse({ regen_password: '' }).error?.issues[0]?.path).toEqual([
            'regen_password',
        ]);
        expect(passwordSchema('disable_password').safeParse({ disable_password: 'rahasia' }).success).toBe(true);
    });

    it('formats the key, the codes and initials', () => {
        expect(plainKey('ABCD EFGH IJ')).toBe('ABCDEFGHIJ');
        expect(codesText(['AAAAA-22222', 'BBBBB-33333'])).toBe('AAAAA-22222\nBBBBB-33333');
        expect(initials('Budi Santoso')).toBe('BS');
    });
});
