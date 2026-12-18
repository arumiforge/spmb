/** Pure text and file helpers of the registration form. */
import type { TFunction } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';

import type { ClassOption, FormFieldProps } from './types';

const zones: Record<string, string> = { 'Asia/Jakarta': 'WIB', 'Asia/Makassar': 'WITA', 'Asia/Jayapura': 'WIT' };

/** "12 Januari 2027 08.00 WIB" from the school-local "Y-m-d H:i" text of the props (no time-zone shift). */
export function localDateTime(value: string | null, locale: string, timezone: string): string | null {
    const match = value ? /^(\d{4})-(\d{2})-(\d{2})(?: (\d{2}):(\d{2}))?/.exec(value) : null;
    if (!match) {
        return null;
    }
    const [, y, m, d, h = '00', i = '00'] = match;
    const date = new Date(Date.UTC(Number(y), Number(m) - 1, Number(d), Number(h), Number(i)));
    const text = formatDate(date, locale, { dateStyle: 'long', timeStyle: 'short', timeZone: 'UTC' });

    return `${text} ${zones[timezone] ?? timezone}`;
}

const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

/** FileDrop accept list of a document type (`jpg` also takes `.jpeg`). */
export function acceptList(extensions: string[]): string[] {
    return extensions.flatMap((extension) => {
        const lower = extension.toLowerCase();

        return lower === 'jpg' ? ['.jpg', '.jpeg'] : [`.${lower}`];
    });
}

/** Images are made smaller on the server, so only other files are checked for size here. */
export function tooBig(file: File, maxSizeKb: number): boolean {
    const extension = file.name.split('.').pop()?.toLowerCase() ?? '';
    const image = file.type.startsWith('image/') || IMAGE_EXTENSIONS.includes(extension);

    return !image && maxSizeKb > 0 && file.size > maxSizeKb * 1024;
}

/** The answer of a field as text for the summary ('' when empty). */
export function answerText(
    field: FormFieldProps,
    value: unknown,
    t: TFunction,
    locale: string,
    classes: ClassOption[],
): string {
    if (value === null || value === undefined || value === '') {
        return '';
    }
    switch (field.type) {
        case 'yes_no':
            return value === true || value === 1 || value === '1'
                ? t('Pendaftaran.page.yes')
                : t('Pendaftaran.page.no');
        case 'choice':
            return field.choices.find((choice) => choice.value === String(value))?.label ?? String(value);
        case 'class':
            return classes.find((option) => option.id === Number(value))?.name ?? String(value);
        case 'date': {
            const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(value));

            return match
                ? formatDate(new Date(Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3]))), locale, {
                      dateStyle: 'long',
                      timeZone: 'UTC',
                  })
                : String(value);
        }
        default:
            return typeof value === 'string' || typeof value === 'number' ? String(value) : '';
    }
}
