import { z } from 'zod';

/** "Siti Aminah" → "SA", "budi" → "B". */
export function initials(name: string): string {
    return name
        .trim()
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0]!.toUpperCase())
        .join('');
}

/** The 6-digit code from the app; spaces are allowed while typing ("123 456"). */
export function codeSchema(message: string) {
    return z.object({
        code: z
            .string()
            .trim()
            .min(1)
            .refine((value) => /^\d{6}$/.test(value.replace(/\s/g, '')), message),
    });
}

/** Password check before regenerating codes or switching off (field names match the server's error keys). */
export function passwordSchema<TName extends 'regen_password' | 'disable_password'>(name: TName) {
    return z.object({ [name]: z.string().min(1) } as Record<TName, z.ZodString>);
}

/** The manual key without the grouping spaces, for the clipboard. */
export function plainKey(secret: string): string {
    return secret.replace(/\s/g, '');
}

/** Recovery codes as text to copy or keep: one per line. */
export function codesText(codes: readonly string[]): string {
    return codes.join('\n');
}
