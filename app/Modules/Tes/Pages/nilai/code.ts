/** "Baca Al-Qur'an" becomes "baca-al-quran", cut to the longest code allowed. */
export function codeFrom(name: string, max: number): string {
    return name
        .normalize('NFD')
        .replace(/[\u0300-\u036f'’`]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .slice(0, max)
        .replace(/^-+|-+$/g, '');
}
