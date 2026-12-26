export interface MaskedText {
    text: string;
    /** Whether something was hidden, so the visitor can be told. */
    hidden: boolean;
}

/**
 * Hides e-mail addresses and numbers of 8 or more digits (NIK, NISN, KK, phone numbers; one space, dot or dash
 * between the digits included), so personal data never leaves the visitor's device. The same rule runs again on the
 * server: keep it in step with TextNormaliser::maskPersonalData() (PHP's /u makes \d match the digits of every
 * script, hence \p{Nd}).
 */
export function maskPersonalData(text: string): MaskedText {
    const masked = text
        .replace(/[^\s@]+@[^\s@]+\.[^\s@]+/gu, '[email]')
        .replace(/\+?\p{Nd}(?:[\s.-]?\p{Nd}){7,}/gu, '[####]');

    return { text: masked, hidden: masked !== text };
}
