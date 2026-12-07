import { z } from 'zod';

/**
 * Plain, friendly Indonesian messages for zod checks (spmb-copy: say how to fix, no jargon).
 * The form kit passes this map on every parse (`useSpmbForm`); a message written in the schema itself
 * (`z.string().min(16, 'NIK harus 16 angka.')`) always wins. `setupZodId()` makes it the global default
 * for parses outside the form kit.
 */
type Issue = z.core.$ZodRawIssue;

const number = (value: number | bigint | Date) =>
    value instanceof Date
        ? new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }).format(value)
        : new Intl.NumberFormat('id-ID').format(value);

function isEmpty(input: unknown): boolean {
    return input === undefined || input === null || (typeof input === 'string' && input.trim() === '');
}

export function idErrorMessage(issue: Issue): string {
    switch (issue.code) {
        case 'invalid_type': {
            if (isEmpty(issue.input)) {
                return 'Wajib diisi.';
            }
            switch (issue.expected) {
                case 'number':
                case 'int':
                case 'bigint':
                    return 'Isi dengan angka.';
                case 'date':
                    return 'Isi dengan tanggal yang benar.';
                case 'boolean':
                    return 'Pilih salah satu.';
                case 'array':
                    return 'Pilih paling sedikit satu.';
                default:
                    return 'Isian belum sesuai.';
            }
        }
        case 'too_small': {
            const min = issue.minimum;
            switch (issue.origin) {
                case 'string':
                    return Number(min) <= 1 ? 'Wajib diisi.' : `Paling sedikit ${number(min)} karakter.`;
                case 'array':
                case 'set':
                    return Number(min) <= 1 ? 'Pilih paling sedikit satu.' : `Pilih paling sedikit ${number(min)}.`;
                case 'date':
                    return `Tanggal paling awal ${number(min)}.`;
                case 'file':
                    return 'Berkas ini kosong. Pilih berkas lain.';
                default:
                    return issue.inclusive ? `Paling kecil ${number(min)}.` : `Harus lebih dari ${number(min)}.`;
            }
        }
        case 'too_big': {
            const max = issue.maximum;
            switch (issue.origin) {
                case 'string':
                    return `Paling banyak ${number(max)} karakter.`;
                case 'array':
                case 'set':
                    return `Paling banyak ${number(max)} pilihan.`;
                case 'date':
                    return `Tanggal paling akhir ${number(max)}.`;
                case 'file':
                    return 'Ukuran berkas terlalu besar.';
                default:
                    return issue.inclusive ? `Paling besar ${number(max)}.` : `Harus kurang dari ${number(max)}.`;
            }
        }
        case 'invalid_format':
            switch (issue.format) {
                case 'email':
                    return 'Alamat email belum benar. Contoh: nama@contoh.com.';
                case 'url':
                    return 'Alamat situs belum benar. Contoh: https://contoh.sch.id.';
                case 'date':
                case 'datetime':
                    return 'Isi dengan tanggal yang benar.';
                default:
                    return 'Format isian belum sesuai.';
            }
        case 'invalid_value':
            return 'Pilih salah satu pilihan yang tersedia.';
        case 'not_multiple_of':
            return `Harus kelipatan ${number(issue.divisor as number)}.`;
        default:
            return 'Isian belum sesuai.';
    }
}

/** Error map for `schema.parse(data, { error: idErrorMap })` and `z.config({ customError })`. */
export const idErrorMap = (issue: Issue): string => idErrorMessage(issue);

/** Makes the Indonesian messages zod's global default (call once at start-up if needed). */
export function setupZodId(): void {
    z.config({ customError: idErrorMap });
}
