import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { monthGrid } from './calendar';
import { fillPercent } from './format';
import type { CalendarDay, Holiday } from './types';

export interface MonthGridProps {
    month: string;
    today: string;
    days: Record<string, CalendarDay>;
    holidays: Record<string, Holiday>;
    onSelect: (date: string) => void;
}

/**
 * Month view in the style of an event calendar: Monday-first weeks, today circled, days of other months greyed.
 * A test day shows its sessions and seats with a fill bar, a holiday its name; on phones both shrink to dots.
 * Each day of the month is a button that opens the day's details.
 */
export function MonthGrid({ month, today, days, holidays, onSelect }: MonthGridProps) {
    const t = useT();
    const weeks = monthGrid(month);

    return (
        <div className="flex flex-col" data-testid="kalender-grid">
            <div aria-hidden="true" className="grid grid-cols-7 border-b">
                {[0, 1, 2, 3, 4, 5, 6].map((index) => (
                    <div
                        key={index}
                        className={cn(
                            'py-2 text-center text-xs font-medium text-muted-foreground sm:text-sm',
                            index === 6 && 'text-destructive/80',
                        )}
                    >
                        {t(`TesJadwal.weekdaysShort.${index}`)}
                    </div>
                ))}
            </div>
            {weeks.map((week) => (
                <div key={week[0]?.date} className="grid grid-cols-7 border-b last:border-b-0">
                    {week.map((cell) => {
                        const day = days[cell.date];
                        const holiday = holidays[cell.date];
                        const isToday = cell.date === today;
                        const full = day !== undefined && day.quota > 0 && day.filled >= day.quota;

                        if (!cell.inMonth) {
                            return (
                                <div
                                    key={cell.date}
                                    aria-hidden="true"
                                    className="min-h-14 border-e bg-muted/30 p-1 text-xs text-muted-foreground/60 last:border-e-0 sm:min-h-24 sm:p-2 sm:text-sm"
                                >
                                    {cell.day}
                                </div>
                            );
                        }

                        const summary = [
                            holiday ? `${t('TesJadwal.holiday')}: ${holiday.note || t('TesJadwal.holiday')}` : null,
                            day
                                ? t('TesJadwal.calendarDaySummary', [day.sessions.length, day.filled, day.quota])
                                : null,
                        ]
                            .filter(Boolean)
                            .join('. ');

                        return (
                            <div key={cell.date} className="border-e last:border-e-0">
                                <button
                                    type="button"
                                    data-date={cell.date}
                                    data-holiday={holiday ? true : undefined}
                                    data-today={isToday || undefined}
                                    onClick={() => onSelect(cell.date)}
                                    aria-label={[day?.day ?? holiday?.day ?? cell.date, summary]
                                        .filter(Boolean)
                                        .join('. ')}
                                    className={cn(
                                        'flex h-full min-h-14 w-full flex-col items-start gap-1 p-1 text-start transition-colors outline-none hover:bg-muted/60 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:ring-inset sm:min-h-24 sm:p-2',
                                        holiday &&
                                            'bg-red-50/70 hover:bg-red-50 dark:bg-red-950/30 dark:hover:bg-red-950/50',
                                    )}
                                >
                                    <span
                                        className={cn(
                                            'inline-flex size-6 items-center justify-center rounded-full text-xs tabular-nums sm:text-sm',
                                            isToday && 'bg-primary font-semibold text-primary-foreground',
                                            holiday && !isToday && 'font-semibold text-red-700 dark:text-red-300',
                                        )}
                                    >
                                        {cell.day}
                                    </span>
                                    {holiday && (
                                        <span className="hidden w-full truncate rounded-sm bg-red-100 px-1.5 py-0.5 text-xs font-medium text-red-800 sm:block dark:bg-red-900/60 dark:text-red-100">
                                            {holiday.note || t('TesJadwal.holiday')}
                                        </span>
                                    )}
                                    {day && (
                                        <span
                                            className={cn(
                                                'hidden w-full flex-col gap-1 rounded-sm px-1.5 py-1 text-xs sm:flex',
                                                full
                                                    ? 'bg-amber-100 text-amber-900 dark:bg-amber-900/50 dark:text-amber-100'
                                                    : 'bg-primary/10 text-foreground',
                                            )}
                                        >
                                            <span className="truncate font-medium">
                                                {t('TesJadwal.calendarSessions', [day.sessions.length])}
                                            </span>
                                            <span className="truncate tabular-nums">
                                                {t('TesJadwal.calendarSeats', [day.filled, day.quota])}
                                            </span>
                                            <span className="h-1 w-full overflow-hidden rounded-full bg-background/80">
                                                <span
                                                    className={cn(
                                                        'block h-full rounded-full',
                                                        full ? 'bg-amber-500' : 'bg-primary',
                                                    )}
                                                    style={{ width: `${fillPercent(day.filled, day.quota)}%` }}
                                                />
                                            </span>
                                        </span>
                                    )}
                                    <span className="flex items-center gap-1 sm:hidden" aria-hidden="true">
                                        {day && (
                                            <span
                                                className={cn(
                                                    'rounded-full px-1 text-[10px] leading-4 font-semibold tabular-nums',
                                                    full
                                                        ? 'bg-amber-500 text-white'
                                                        : 'bg-primary text-primary-foreground',
                                                )}
                                            >
                                                {day.sessions.length}
                                            </span>
                                        )}
                                        {holiday && <span className="size-1.5 rounded-full bg-red-500" />}
                                    </span>
                                </button>
                            </div>
                        );
                    })}
                </div>
            ))}
        </div>
    );
}
