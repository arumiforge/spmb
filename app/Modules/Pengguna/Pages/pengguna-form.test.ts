import { describe, expect, it } from 'vitest';

import { idErrorMap } from '@/lib/zod-id';

import {
    canToggle,
    initials,
    keptRoles,
    penggunaPayload,
    penggunaSchema,
    toInterviewLevel,
    type RoleOption,
} from './pengguna-form';

const roles: RoleOption[] = [
    { key: 'superadmin', title: 'Super Admin', description: '', locked: true },
    { key: 'admin', title: 'Admin Sekolah', description: '', locked: false },
    { key: 'panitia', title: 'Panitia', description: '', locked: false },
];
const text = { usernameFormat: 'Huruf, angka, titik.', rolesRequired: 'Pilih minimal satu peran.' };
const valid = {
    full_name: 'Siti Aminah',
    username: 'siti.aminah',
    email: 'siti@contoh.sch.id',
    roles: ['panitia'],
    wawancara: 'none' as const,
};

const messages = (result: { success: boolean; error?: { issues: Array<{ path: PropertyKey[]; message: string }> } }) =>
    Object.fromEntries((result.error?.issues ?? []).map((issue) => [issue.path.join('.'), issue.message]));

describe('Pengguna form rules', () => {
    it('accepts a complete account', () => {
        expect(penggunaSchema(text, roles, false).safeParse(valid).success).toBe(true);
    });

    it('explains wrong usernames, emails and a missing role', () => {
        const result = penggunaSchema(text, roles, false).safeParse(
            { ...valid, full_name: '', username: 'siti aminah', email: 'siti', roles: [] },
            { error: idErrorMap },
        );

        expect(messages(result)).toMatchObject({
            full_name: 'Wajib diisi.',
            username: 'Huruf, angka, titik.',
            email: 'Alamat email belum benar. Contoh: nama@contoh.com.',
        });
        // The role rule runs once the fields themselves are fine.
        expect(messages(penggunaSchema(text, roles, false).safeParse({ ...valid, roles: [] }))).toEqual({
            roles: 'Pilih minimal satu peran.',
        });
    });

    it('counts a locked role the user already has', () => {
        expect(keptRoles(['superadmin'], roles)).toEqual(['superadmin']);
        expect(penggunaSchema(text, roles, false).safeParse({ ...valid, roles: ['superadmin'] }).success).toBe(true);
    });

    it('does not ask for roles on the own account', () => {
        expect(penggunaSchema(text, roles, true).safeParse({ ...valid, roles: [] }).success).toBe(true);
    });

    it('lets only unlocked roles of other accounts be ticked', () => {
        expect(canToggle(roles[0]!, false)).toBe(false);
        expect(canToggle(roles[1]!, false)).toBe(true);
        expect(canToggle(roles[1]!, true)).toBe(false);
    });

    it('sends unlocked roles and the interview access, never for the own account', () => {
        const values = {
            ...valid,
            username: ' Siti.Aminah ',
            roles: ['superadmin', 'admin'],
            wawancara: 'edit' as const,
        };

        expect(penggunaPayload(values, roles, false)).toEqual({
            full_name: 'Siti Aminah',
            username: 'siti.aminah',
            email: 'siti@contoh.sch.id',
            roles: ['admin'],
            wawancara: 'edit',
        });
        expect(penggunaPayload({ ...values, wawancara: 'none' }, roles, false).wawancara).toBe('');
        expect(penggunaPayload(values, roles, true)).not.toHaveProperty('roles');
        expect(penggunaPayload(values, roles, true)).not.toHaveProperty('wawancara');
    });

    it('reads the saved interview access and makes initials', () => {
        expect(toInterviewLevel('')).toBe('none');
        expect(toInterviewLevel('view')).toBe('view');
        expect(toInterviewLevel('edit')).toBe('edit');
        expect(initials('Siti Aminah Putri')).toBe('SA');
        expect(initials('budi')).toBe('B');
    });
});
