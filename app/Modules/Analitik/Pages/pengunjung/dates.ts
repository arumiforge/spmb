import { formatDate } from '@/lib/locale';

/** A YYYY-MM-DD day as text. The day is already the school's own, so it is read and written as UTC. */
export function formatDay(day: string, locale: string, options?: Intl.DateTimeFormatOptions): string {
    return formatDate(`${day}T00:00:00Z`, locale, {
        ...(options ?? { day: 'numeric', month: 'long', year: 'numeric' }),
        timeZone: 'UTC',
    });
}
