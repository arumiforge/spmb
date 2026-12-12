import { router } from '@inertiajs/react';

import { useConfirm } from '@/components/spmb';
import { Notice } from '@/components/admin/Notice';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { ActiveBadge } from './ActiveBadge';
import { addSessionUrl, sessionsOnDateUrl } from './calendar';
import { seatText } from './format';
import type { CalendarDay, Holiday } from './types';

/**
 * What happens on one day of the calendar: the holiday (with "Hapus hari libur"), or the sessions with their
 * seats and a link to the session list filtered on the date, plus "Tambah sesi" and "Jadikan hari libur".
 */
export function DayDetails({
    date,
    day,
    holiday,
    links,
    onAddHoliday,
}: {
    date: string;
    day: CalendarDay | undefined;
    holiday: Holiday | undefined;
    links: { sessions: string; addSession: string };
    onAddHoliday: (date: string) => void;
}) {
    const t = useT();
    const { confirm, dialog } = useConfirm();

    const removeHoliday = async (row: Holiday) => {
        const ok = await confirm({
            title: t('TesJadwal.holidayDeleteConfirm', [row.day]),
            confirmLabel: t('TesJadwal.delete'),
            cancelLabel: t('TesJadwal.cancel'),
            tone: 'destructive',
        });
        if (ok) {
            router.post(row.delete, {}, { preserveScroll: true });
        }
    };

    return (
        <div className="flex flex-col gap-4">
            {holiday && (
                <Notice tone="warning">
                    <span className="font-medium">{holiday.note || t('TesJadwal.holiday')}. </span>
                    {t('TesJadwal.holidayDayText')}
                </Notice>
            )}

            {day ? (
                <ul
                    className="flex max-h-[50dvh] flex-col divide-y overflow-y-auto rounded-md border"
                    aria-label={t('TesJadwal.sessionsTitle')}
                >
                    {day.sessions.map((session) => (
                        <li key={session.id} className="flex flex-col gap-1 px-3 py-2.5 text-sm">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <span className="font-medium tabular-nums">{session.time}</span>
                                {!session.active && <ActiveBadge active={false} off={t('TesJadwal.sessionClosed')} />}
                            </div>
                            <div className="text-muted-foreground">
                                {[session.label, session.room].filter(Boolean).join(' · ')}
                            </div>
                            <div className="tabular-nums">
                                {seatText(
                                    {
                                        filled: session.filled,
                                        quota: session.quota,
                                        free: Math.max(0, session.quota - session.filled),
                                    },
                                    t,
                                )}
                            </div>
                        </li>
                    ))}
                </ul>
            ) : (
                !holiday && <p className="text-sm text-muted-foreground">{t('TesJadwal.calendarDayEmpty')}</p>
            )}

            <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:justify-end">
                {holiday && (
                    <Button
                        type="button"
                        variant="outline"
                        className="text-destructive"
                        onClick={() => void removeHoliday(holiday)}
                    >
                        <Icon name="calendar-remove-01" />
                        {t('TesJadwal.holidayDelete')}
                    </Button>
                )}
                {!holiday && !day && (
                    <Button type="button" variant="outline" onClick={() => onAddHoliday(date)}>
                        <Icon name="calendar-block-01" />
                        {t('TesJadwal.holidayMark')}
                    </Button>
                )}
                {!holiday && (
                    <Button variant="outline" asChild>
                        <a href={addSessionUrl(links.addSession, date)}>
                            <Icon name="add-01" />
                            {t('TesJadwal.calendarAddSession')}
                        </a>
                    </Button>
                )}
                {day && (
                    <Button asChild>
                        <a href={sessionsOnDateUrl(links.sessions, date)}>
                            <Icon name="time-schedule" />
                            {t('TesJadwal.calendarOpenSessions')}
                        </a>
                    </Button>
                )}
            </div>
            {dialog}
        </div>
    );
}
