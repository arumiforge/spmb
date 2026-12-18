import { formatNumber } from '@/lib/locale';

/** "512 KB", "2 MB", "1,5 MB": a document's size limit in the visitor's number format. */
export function fileSize(kb: number, locale: string): { unit: 'kb' | 'mb'; size: string } {
    if (kb < 1024) {
        return { unit: 'kb', size: formatNumber(kb, locale) };
    }

    return { unit: 'mb', size: formatNumber(kb / 1024, locale, { maximumFractionDigits: 1 }) };
}

/** "JPG, PNG, PDF". */
export function fileFormats(extensions: string[]): string {
    return extensions.map((extension) => extension.toUpperCase()).join(', ');
}
