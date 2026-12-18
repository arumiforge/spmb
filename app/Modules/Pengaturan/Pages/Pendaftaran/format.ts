import { formatDate } from '@/lib/locale';

/**
 * Dates and times of the registration-setup pages. The server sends wall-clock values already in the school's
 * time zone (`2027-07-01`, `2027-01-04T08:00`); both are read and written as local values so the shown time is
 * the school's whatever the device's zone is.
 */
export function formatDay(value: string | null | undefined, locale: string): string | null {
    return value ? formatDate(`${value.slice(0, 10)}T00:00:00`, locale, { dateStyle: 'medium' }) : null;
}

export function formatMoment(value: string | null | undefined, locale: string): string | null {
    return value ? formatDate(value, locale, { dateStyle: 'medium', timeStyle: 'short' }) : null;
}
