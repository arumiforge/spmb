import { Link, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import { z } from 'zod';

import { EmptyState, InputField, SpmbForm, useSpmbForm } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { SharedProps } from '@/types';
import { FormSheet } from '@modules/Pengaturan/Pages/Pendaftaran/FormSheet';
import { formatDay } from '@modules/Pengaturan/Pages/Pendaftaran/format';
import { ListCard } from '@modules/Pengaturan/Pages/Pendaftaran/ListCard';
import { RowActions } from '@modules/Pengaturan/Pages/Pendaftaran/RowActions';

import { timeRange, useSheet, type Crumb } from './jadwal';

export interface CalendarSession {
    id: number;
    startsAt: string;
    endsAt: string;
    label: string | null;
    room: string;
    filled: number;
    quota: number;
    isActive: boolean;
}

export interface CalendarDay {
    date: string;
    sessions: CalendarSession[];
    filled: number;
    quota: number;
}

export interface CalendarHoliday {
    id: number;
    date: string;
    note: string;
    destroyUrl: string;
}

export interface KalenderProps {
    title: string;
    description: string;
    breadcrumbs: Crumb[];
    /** `YYYY-MM`. */
    month: string;
    today: string;
    days: CalendarDay[];
    /** Holidays from the first day of the month on. */
    holidays: CalendarHoliday[];
    limits: { rangeMax: number; noteMax: number };
    urls: { previous: string; next: string; thisMonth: string; store: string; sessions: string };
}

const FORM = 'libur-form';
/** Rules live in KalenderController on the server; its messages land on the same fields. */
const schema = z.looseObject({});

/** Dates of the month grid, Monday first, padded with nulls before the first day. */
function grid(month: string): (string | null)[] {
    const [year = 1970, monthNumber = 1] = month.split('-').map(Number);
    const first = new Date(Date.UTC(year, monthNumber - 1, 1));
    const length = new Date(Date.UTC(year, monthNumber, 0)).getUTCDate();
    const lead = (first.getUTCDay() + 6) % 7;
    const cells: (string | null)[] = Array.from({ length: lead }, () => null);

    for (let day = 1; day <= length; day++) {
        cells.push(`${month}-${String(day).padStart(2, '0')}`);
    }

    return cells;
}

/** Short weekday names, Monday first (1 January 2024 was a Monday). */
function weekdays(locale: string): string[] {
    const format = new Intl.DateTimeFormat(locale, { weekday: 'short', timeZone: 'UTC' });

    return Array.from({ length: 7 }, (_, index) => format.format(new Date(Date.UTC(2024, 0, 1 + index))));
}

function monthTitle(month: string, locale: string): string {
    const [year = 1970, monthNumber = 1] = month.split('-').map(Number);

    return new Intl.DateTimeFormat(locale, { month: 'long', year: 'numeric', timeZone: 'UTC' }).format(
        new Date(Date.UTC(year, monthNumber - 1, 1)),
    );
}

/**
 * "Kalender Tes" (`tes.atur`, D-059, D-151): the month's test days with their sessions and seats, and the holidays
 * — dates without tests. A holiday can span up to the range limit; a date with sessions cannot become one.
 */
export default function Kalender() {
    const { month, today, days, holidays, limits, urls, locale } = usePage<SharedProps & KalenderProps>().props;
    const t = useT();
    const [adding, setAdding] = useState(false);
    const byDate = new Map(days.map((day) => [day.date, day]));
    const holidayByDate = new Map(holidays.map((holiday) => [holiday.date, holiday]));
    const weekdayLabels = weekdays(locale);
    const sessionsCount = days.reduce((sum, day) => sum + day.sessions.length, 0);

    const add = (
        <Button type="button" onClick={() => setAdding(true)}>
            <Icon name="calendar-plus-01" aria-hidden />
            {t('TesJadwal.calendar.holidayAdd')}
        </Button>
    );

    return (
        <div className="flex flex-col gap-6">
            <ListCard
                title={monthTitle(month, locale)}
                intro={
                    sessionsCount > 0
                        ? t('TesJadwal.calendar.summary', {
                              days: days.length,
                              sessions: sessionsCount,
                              filled: days.reduce((sum, day) => sum + day.filled, 0),
                              quota: days.reduce((sum, day) => sum + day.quota, 0),
                          })
                        : t('TesJadwal.calendar.noSessions')
                }
                icon="calendar-03"
                action={
                    <nav className="flex flex-wrap items-center gap-2" aria-label={t('TesJadwal.calendar.title')}>
                        <Button asChild variant="outline" size="sm">
                            <Link href={urls.previous} preserveScroll>
                                <Icon name="arrow-left-01-round" aria-hidden className="rtl:rotate-180" />
                                {t('TesJadwal.calendar.previous')}
                            </Link>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <Link href={urls.thisMonth} preserveScroll>
                                {t('TesJadwal.calendar.thisMonth')}
                            </Link>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <Link href={urls.next} preserveScroll>
                                {t('TesJadwal.calendar.next')}
                                <Icon name="arrow-right-01-round" aria-hidden className="rtl:rotate-180" />
                            </Link>
                        </Button>
                    </nav>
                }
            >
                <div className="hidden grid-cols-7 gap-1 md:grid" role="grid" aria-label={monthTitle(month, locale)}>
                    {weekdayLabels.map((label) => (
                        <div
                            key={label}
                            role="columnheader"
                            className="p-1 text-center text-xs font-medium text-muted-foreground"
                        >
                            {label}
                        </div>
                    ))}
                    {grid(month).map((date, index) => {
                        if (date === null) {
                            return <div key={`pad-${index}`} aria-hidden />;
                        }
                        const day = byDate.get(date);
                        const holiday = holidayByDate.get(date);

                        return (
                            <div
                                key={date}
                                role="gridcell"
                                className={cn(
                                    'flex min-h-20 flex-col gap-1 rounded-md border p-1.5 text-xs',
                                    holiday && 'border-dashed bg-muted',
                                    day && 'border-primary/40 bg-primary/5',
                                    date === today && 'ring-2 ring-primary',
                                )}
                            >
                                <span className="font-semibold tabular-nums">{Number(date.slice(8))}</span>
                                {holiday && <span className="break-words text-muted-foreground">{holiday.note}</span>}
                                {day && (
                                    <>
                                        <span>
                                            {t('TesJadwal.calendar.daySessions', { count: day.sessions.length })}
                                        </span>
                                        <span className="text-muted-foreground tabular-nums">
                                            {t('TesJadwal.common.seats', { filled: day.filled, quota: day.quota })}
                                        </span>
                                    </>
                                )}
                            </div>
                        );
                    })}
                </div>

                <section className="mt-6 flex flex-col gap-3" aria-labelledby="sesi-bulan-ini">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <h3 id="sesi-bulan-ini" className="text-sm font-semibold">
                            {t('TesJadwal.calendar.sessionsTitle')}
                        </h3>
                        <Button asChild variant="link" size="sm">
                            <Link href={urls.sessions}>{t('TesJadwal.calendar.openSessions')}</Link>
                        </Button>
                    </div>
                    {days.length === 0 ? (
                        <p className="rounded-lg border border-dashed p-3 text-sm text-muted-foreground">
                            {t('TesJadwal.calendar.noSessions')}
                        </p>
                    ) : (
                        <ul className="divide-y rounded-lg border">
                            {days.map((day) => (
                                <li key={day.date} className="flex flex-col gap-2 p-3">
                                    <span className="flex flex-wrap items-center gap-2 font-medium">
                                        {formatDay(day.date, locale)}
                                        {day.date === today && <Badge>{t('TesJadwal.calendar.today')}</Badge>}
                                    </span>
                                    <ul className="flex flex-col gap-1 text-sm">
                                        {day.sessions.map((session) => (
                                            <li
                                                key={session.id}
                                                className="flex flex-wrap items-center gap-x-3 gap-y-1"
                                            >
                                                <span className="tabular-nums">
                                                    {timeRange(session.startsAt, session.endsAt)}
                                                </span>
                                                <span>{session.label ?? session.room}</span>
                                                {session.label && (
                                                    <span className="text-muted-foreground">{session.room}</span>
                                                )}
                                                <span className="text-muted-foreground tabular-nums">
                                                    {t('TesJadwal.common.seats', {
                                                        filled: session.filled,
                                                        quota: session.quota,
                                                    })}
                                                </span>
                                                {!session.isActive && (
                                                    <Badge variant="outline">{t('TesJadwal.calendar.inactive')}</Badge>
                                                )}
                                            </li>
                                        ))}
                                    </ul>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </ListCard>

            <ListCard
                title={t('TesJadwal.calendar.holidaysTitle')}
                intro={t('TesJadwal.calendar.holidaysIntro')}
                icon="calendar-block-01"
                action={holidays.length > 0 ? add : undefined}
            >
                {holidays.length === 0 ? (
                    <EmptyState
                        icon="calendar-block-01"
                        title={t('TesJadwal.calendar.holidaysEmpty')}
                        action={add}
                        compact
                    />
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {holidays.map((holiday) => (
                            <li key={holiday.id} className="flex items-center gap-3 p-2 ps-3">
                                <div className="grid min-w-0 flex-1 gap-0.5">
                                    <span className="font-medium">{formatDay(holiday.date, locale)}</span>
                                    <span className="text-sm break-words text-muted-foreground">{holiday.note}</span>
                                </div>
                                <RowActions
                                    name={holiday.note}
                                    actions={[
                                        {
                                            key: 'delete',
                                            label: t('TesJadwal.calendar.holidayDelete'),
                                            icon: 'delete-02',
                                            destructive: true,
                                            confirm: {
                                                title: t('TesJadwal.calendar.holidayDeleteTitle', {
                                                    date: formatDay(holiday.date, locale) ?? holiday.date,
                                                }),
                                                description: t('TesJadwal.calendar.holidayDeleteBody'),
                                                destructive: true,
                                            },
                                            visit: { method: 'delete', url: holiday.destroyUrl },
                                        },
                                    ]}
                                />
                            </li>
                        ))}
                    </ul>
                )}
            </ListCard>

            {adding && <HolidayForm limits={limits} storeUrl={urls.store} onClose={() => setAdding(false)} />}
        </div>
    );
}

function HolidayForm({
    limits,
    storeUrl,
    onClose,
}: {
    limits: KalenderProps['limits'];
    storeUrl: string;
    onClose: () => void;
}) {
    const t = useT();
    const sheet = useSheet(onClose);
    const form = useSpmbForm({ schema, defaultValues: { date: '', date_to: '', note: '' } });

    return (
        <FormSheet
            {...sheet}
            title={t('TesJadwal.calendar.holidayAddTitle')}
            description={t('TesJadwal.calendar.holidayFormIntro')}
            formId={FORM}
            processing={form.formState.isSubmitting}
        >
            <SpmbForm
                id={FORM}
                form={form}
                action={storeUrl}
                method="post"
                onSuccess={() => sheet.onOpenChange(false)}
                className="flex flex-col gap-5"
            >
                <InputField name="date" type="date" label={t('TesJadwal.calendar.holidayDate')} required />
                <InputField
                    name="date_to"
                    type="date"
                    label={t('TesJadwal.calendar.holidayDateTo')}
                    description={t('TesJadwal.calendar.holidayDateToHelp', { max: limits.rangeMax })}
                />
                <InputField
                    name="note"
                    label={t('TesJadwal.calendar.holidayNote')}
                    description={t('TesJadwal.calendar.holidayNoteHelp')}
                    required
                />
            </SpmbForm>
        </FormSheet>
    );
}

Kalender.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
