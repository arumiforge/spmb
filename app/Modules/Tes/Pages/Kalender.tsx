import { Link, router, usePage } from '@inertiajs/react';
import { useMemo, useState, type ReactNode } from 'react';

import { EmptyState, useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { dayLabel, monthUrl } from './jadwal/calendar';
import { DayDetails } from './jadwal/DayDetails';
import { FormDialog } from './jadwal/FormDialog';
import { HolidayForm } from './jadwal/HolidayForm';
import { MonthGrid } from './jadwal/MonthGrid';
import type { CalendarDay, Holiday, KalenderProps } from './jadwal/types';

/**
 * Kalender Tes: one month of test days (sessions and seats per day) and holidays, with month navigation
 * (`?bulan=YYYY-MM`). A day opens its details; holidays are added (one date or a range) and deleted here.
 */
export default function Kalender() {
    const { month, monthLabel, prev, next, thisMonth, today, days, holidays, upcoming, summary, limits, links } =
        usePage<KalenderProps>().props;
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [selected, setSelected] = useState<string | null>(null);
    const [holidayDate, setHolidayDate] = useState<string | null>(null);

    const byDate = useMemo(
        () => Object.fromEntries(days.map((day) => [day.date, day])) as Record<string, CalendarDay>,
        [days],
    );
    const holidayByDate = useMemo(
        () => Object.fromEntries(holidays.map((holiday) => [holiday.date, holiday])) as Record<string, Holiday>,
        [holidays],
    );
    const go = (target: string) => monthUrl(links.calendar, target);

    const removeHoliday = async (holiday: Holiday) => {
        const ok = await confirm({
            title: t('TesJadwal.holidayDeleteConfirm', [holiday.day]),
            confirmLabel: t('TesJadwal.delete'),
            cancelLabel: t('TesJadwal.cancel'),
            tone: 'destructive',
        });
        if (ok) {
            router.post(holiday.delete, {}, { preserveScroll: true });
        }
    };

    const selectedDay = selected ? byDate[selected] : undefined;
    const selectedHoliday = selected ? holidayByDate[selected] : undefined;

    return (
        <div className="flex flex-col gap-6">
            <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div className="flex items-center gap-2">
                    <Button variant="outline" size="icon" asChild>
                        <Link href={go(prev)} preserveScroll aria-label={t('TesJadwal.calendarPrev')}>
                            <Icon name="arrow-left-01-round" />
                        </Link>
                    </Button>
                    <Button variant="outline" size="icon" asChild>
                        <Link href={go(next)} preserveScroll aria-label={t('TesJadwal.calendarNext')}>
                            <Icon name="arrow-right-01-round" />
                        </Link>
                    </Button>
                    <h2 className="ms-1 text-lg font-semibold sm:text-xl" aria-live="polite">
                        {monthLabel}
                    </h2>
                    {month !== thisMonth && (
                        <Button variant="ghost" size="sm" asChild>
                            <Link href={go(thisMonth)} preserveScroll>
                                {t('TesJadwal.calendarToday')}
                            </Link>
                        </Button>
                    )}
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button type="button" variant="outline" onClick={() => setHolidayDate('')}>
                        <Icon name="calendar-block-01" />
                        {t('TesJadwal.holidayAdd')}
                    </Button>
                    <Button asChild>
                        <a href={links.generator}>
                            <Icon name="calendar-plus-01" />
                            {t('TesJadwal.sessionGenerate')}
                        </a>
                    </Button>
                </div>
            </div>

            <div className="flex flex-col gap-2 text-sm sm:flex-row sm:items-center sm:justify-between">
                <p className="text-muted-foreground">
                    {summary.sessions > 0
                        ? t('TesJadwal.calendarSummary', [
                              summary.days,
                              summary.sessions,
                              summary.filled,
                              summary.quota,
                          ])
                        : t('TesJadwal.calendarNoSessions')}
                </p>
                <ul
                    className="flex flex-wrap gap-x-4 gap-y-1 text-muted-foreground"
                    aria-label={t('TesJadwal.calendarLegend')}
                >
                    <li className="flex items-center gap-1.5">
                        <span className="size-2.5 rounded-sm bg-primary/30" aria-hidden="true" />
                        {t('TesJadwal.calendarLegendTest')}
                    </li>
                    <li className="flex items-center gap-1.5">
                        <span className="size-2.5 rounded-sm bg-amber-400" aria-hidden="true" />
                        {t('TesJadwal.calendarLegendFull')}
                    </li>
                    <li className="flex items-center gap-1.5">
                        <span className="size-2.5 rounded-sm bg-red-400" aria-hidden="true" />
                        {t('TesJadwal.calendarLegendHoliday')}
                    </li>
                </ul>
            </div>

            <Card className="overflow-hidden py-0">
                <MonthGrid month={month} today={today} days={byDate} holidays={holidayByDate} onSelect={setSelected} />
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{t('TesJadwal.holidaysTitle')}</CardTitle>
                    <CardDescription>{t('TesJadwal.holidaysIntro')}</CardDescription>
                </CardHeader>
                <CardContent>
                    {upcoming.length === 0 ? (
                        <EmptyState
                            compact
                            icon="calendar-block-01:rounded-bulk"
                            title={t('TesJadwal.holidaysEmpty')}
                            description={t('TesJadwal.holidaysEmptyText')}
                            action={
                                <Button type="button" variant="outline" onClick={() => setHolidayDate('')}>
                                    <Icon name="calendar-block-01" />
                                    {t('TesJadwal.holidayAdd')}
                                </Button>
                            }
                        />
                    ) : (
                        <ul className="flex flex-col divide-y" aria-label={t('TesJadwal.holidaysTitle')}>
                            {upcoming.map((holiday) => (
                                <li key={holiday.id} className="flex items-center justify-between gap-3 py-2.5">
                                    <div className="min-w-0">
                                        <div className="font-medium">{holiday.note || t('TesJadwal.holiday')}</div>
                                        <div className="text-sm text-muted-foreground">{holiday.day}</div>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        className="text-destructive"
                                        onClick={() => void removeHoliday(holiday)}
                                    >
                                        <Icon name="delete-02" />
                                        <span className="max-sm:sr-only">{t('TesJadwal.delete')}</span>
                                        <span className="sr-only">{` ${holiday.day}`}</span>
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={selected !== null}
                onOpenChange={(open) => !open && setSelected(null)}
                title={selected ? (selectedDay?.day ?? selectedHoliday?.day ?? dayLabel(selected)) : ''}
                description={
                    selectedDay
                        ? t('TesJadwal.calendarDaySummary', [
                              selectedDay.sessions.length,
                              selectedDay.filled,
                              selectedDay.quota,
                          ])
                        : undefined
                }
            >
                {selected && (
                    <DayDetails
                        date={selected}
                        day={selectedDay}
                        holiday={selectedHoliday}
                        links={links}
                        onAddHoliday={(date) => {
                            setSelected(null);
                            setHolidayDate(date);
                        }}
                    />
                )}
            </FormDialog>

            <FormDialog
                open={holidayDate !== null}
                onOpenChange={(open) => !open && setHolidayDate(null)}
                title={t('TesJadwal.holidayAddTitle')}
                description={t('TesJadwal.holidaysIntro')}
            >
                {holidayDate !== null && (
                    <HolidayForm
                        date={holidayDate}
                        limits={limits}
                        action={links.addHoliday}
                        onDone={() => setHolidayDate(null)}
                    />
                )}
            </FormDialog>
            {dialog}
        </div>
    );
}

Kalender.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
