import { describe, expect, it } from 'vitest';
import { z } from 'zod';

import { idErrorMap } from './zod-id';

const message = (schema: z.ZodType, value: unknown) => {
    const result = schema.safeParse(value, { error: idErrorMap });

    return result.success ? null : result.error.issues[0]?.message;
};

describe('idErrorMap', () => {
    it('says "Wajib diisi." for empty required fields', () => {
        expect(message(z.string().min(1), '')).toBe('Wajib diisi.');
        expect(message(z.string(), undefined)).toBe('Wajib diisi.');
        expect(message(z.number(), undefined)).toBe('Wajib diisi.');
    });

    it('explains lengths, numbers and choices plainly', () => {
        expect(message(z.string().min(8), 'abc')).toBe('Paling sedikit 8 karakter.');
        expect(message(z.string().max(5), 'abcdefg')).toBe('Paling banyak 5 karakter.');
        expect(message(z.number(), 'x')).toBe('Isi dengan angka.');
        expect(message(z.number().min(1000), 5)).toBe('Paling kecil 1.000.');
        expect(message(z.number().max(10), 11)).toBe('Paling besar 10.');
        expect(message(z.enum(['L', 'P']), 'X')).toBe('Pilih salah satu pilihan yang tersedia.');
        expect(message(z.array(z.string()).min(1), [])).toBe('Pilih paling sedikit satu.');
    });

    it('gives an example for email addresses', () => {
        expect(message(z.email(), 'budi@')).toBe('Alamat email belum benar. Contoh: nama@contoh.com.');
    });

    it('keeps messages written in the schema', () => {
        expect(message(z.string().length(16, 'NIK harus 16 angka.'), '123')).toBe('NIK harus 16 angka.');
    });
});
