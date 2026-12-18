import { describe, expect, it } from 'vitest';

import { makeT } from '@/lib/i18n';

import { penggunaDefaults, penggunaPayload, penggunaSchema } from './pengguna-form';

const t = makeT({});

const valid = { name: 'Rina Lestari', username: 'rina', email: '', roles: ['panitia'], interview: 'none' as const };

function messages(creating: boolean, values: Record<string, unknown>): Record<string, string> {
    const result = penggunaSchema(t, creating).safeParse(values);

    return result.success
        ? {}
        : Object.fromEntries(result.error.issues.map((issue) => [issue.path.join('.'), issue.message]));
}

describe('penggunaSchema', () => {
    it('accepts a complete new account', () => {
        expect(messages(true, valid)).toEqual({});
    });

    it('needs a username for a new account, but an older account may keep only an email', () => {
        expect(messages(true, { ...valid, username: '' })).toEqual({
            username: 'Pengguna.validation.usernameRequired',
        });
        expect(messages(false, { ...valid, username: '', email: 'rina@contoh.sch.id' })).toEqual({});
        expect(messages(false, { ...valid, username: '', email: '' })).toEqual({
            username: 'Pengguna.validation.usernameOrEmail',
        });
    });

    it('checks the username pattern, the email and at least one role', () => {
        expect(messages(true, { ...valid, username: 'Rina Lestari', email: 'bukan-email', roles: [] })).toEqual({
            username: 'Pengguna.validation.usernameFormat',
            email: 'Pengguna.validation.emailFormat',
            roles: 'Pengguna.validation.rolesRequired',
        });
        expect(messages(true, { ...valid, name: '  ' })).toEqual({ name: 'Pengguna.validation.nameRequired' });
        expect(messages(true, { ...valid, interview: 'semua' })).toEqual({
            interview: 'Pengguna.validation.interviewChoice',
        });
    });
});

describe('penggunaPayload', () => {
    it('sends empty username and email as null and leaves out what may not change', () => {
        const values = { ...valid, username: ' ', email: '', interview: 'view' as const };

        expect(penggunaPayload(values, { sendRoles: false, sendInterview: false })).toEqual({
            name: 'Rina Lestari',
            username: null,
            email: null,
        });
        expect(penggunaPayload(values, { sendRoles: true, sendInterview: true })).toMatchObject({
            roles: ['panitia'],
            interview: 'view',
        });
    });

    it('starts a new account empty, without interview access', () => {
        expect(penggunaDefaults(null)).toEqual({ name: '', username: '', email: '', roles: [], interview: 'none' });
    });
});
