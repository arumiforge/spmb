import { router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { EmptyState, useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { GeneratorPreview as Preview } from './types';

/** Days listed before "Tampilkan semua hari". */
export const PREVIEW_DAYS_SHOWN = 14;

function Stat({ label, value }: { label: string; value: ReactNode }) {
    return (
        <div className="rounded-md border px-3 py-2">
            <div className="text-xs text-muted-foreground">{label}</div>
            <div className="text-xl font-semibold tabular-nums">{value}</div>
        </div>
    );
}

/**
 * The generator's preview: totals, the sessions per day, the days and times skipped (holiday, time already
 * taken in the room), and "Buat N sesi", which sends exactly the previewed input. When the form changed since,
 * the button is off until a new preview is made.
 */
export function GeneratorPreview({ preview, stale, action }: { preview: Preview; stale: boolean; action: string }) {
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [allDays, setAllDays] = useState(false);
    const [sending, setSending] = useState(false);
    const numbers = new Intl.NumberFormat('id-ID');
    const skipped = preview.skippedHolidays.length + preview.skippedOverlaps.length;
    const days = allDays ? preview.days : preview.days.slice(0, PREVIEW_DAYS_SHOWN);

    const create = async () => {
        const ok = await confirm({
            title: t('TesJadwal.genCreateConfirm', [numbers.format(preview.count)]),
            description: t('TesJadwal.genCreateConfirmText'),
            confirmLabel: t('TesJadwal.genCreate', [numbers.format(preview.count)]),
            cancelLabel: t('TesJadwal.cancel'),
        });
        if (ok) {
            router.post(
                action,
                { ...preview.input, wave_id: preview.input.wave_id ?? '' },
                {
                    onStart: () => setSending(true),
                    onFinish: () => setSending(false),
                },
            );
        }
    };

    return (
        <Card id="pratinjau" role="region" aria-labelledby="pratinjau-judul">
            <CardHeader>
                <CardTitle id="pratinjau-judul">{t('TesJadwal.genPreviewTitle')}</CardTitle>
                <CardDescription>{t('TesJadwal.genPreviewIntro')}</CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-5">
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <Stat label={t('TesJadwal.genStatDays')} value={numbers.format(preview.days.length)} />
                    <Stat label={t('TesJadwal.genStatSessions')} value={numbers.format(preview.count)} />
                    <Stat label={t('TesJadwal.genStatSeats')} value={numbers.format(preview.seats)} />
                    <Stat label={t('TesJadwal.genStatSkipped')} value={numbers.format(skipped)} />
                </div>

                {stale && <Notice tone="warning">{t('TesJadwal.genStale')}</Notice>}

                {preview.count === 0 ? (
                    <EmptyState
                        compact
                        icon="calendar-03:rounded-bulk"
                        title={t('TesJadwal.genNothingTitle')}
                        description={t('TesJadwal.genNothing')}
                    />
                ) : (
                    <section aria-labelledby="pratinjau-hari" className="flex flex-col gap-2">
                        <h3 id="pratinjau-hari" className="text-sm font-semibold">
                            {t('TesJadwal.genNewSessions')}
                        </h3>
                        <ul className="flex flex-col divide-y rounded-md border">
                            {days.map((day) => (
                                <li key={day.date} className="flex flex-col gap-2 px-3 py-2.5 text-sm">
                                    <div className="flex flex-wrap items-baseline justify-between gap-2">
                                        <span className="font-medium">{day.day}</span>
                                        <span className="text-muted-foreground tabular-nums">
                                            {t('TesJadwal.genDayTotals', [day.sessions, numbers.format(day.seats)])}
                                        </span>
                                    </div>
                                    <ul className="flex flex-wrap gap-1.5">
                                        {day.rows.map((row, index) => (
                                            <li key={index} className="rounded-sm bg-muted px-2 py-1 text-xs">
                                                <span className="font-medium">{row.label}</span>
                                                {` · ${row.time} · ${row.room}`}
                                            </li>
                                        ))}
                                        {day.sessions > day.rows.length && (
                                            <li className="px-2 py-1 text-xs text-muted-foreground">
                                                {t('TesJadwal.genMore', [day.sessions - day.rows.length])}
                                            </li>
                                        )}
                                    </ul>
                                </li>
                            ))}
                        </ul>
                        {preview.days.length > PREVIEW_DAYS_SHOWN && (
                            <Button
                                type="button"
                                variant="ghost"
                                className="self-start"
                                onClick={() => setAllDays(!allDays)}
                            >
                                {allDays
                                    ? t('TesJadwal.genShowFewerDays')
                                    : t('TesJadwal.genShowAllDays', [preview.days.length])}
                            </Button>
                        )}
                    </section>
                )}

                {preview.skippedHolidays.length > 0 && (
                    <section aria-labelledby="pratinjau-libur" className="flex flex-col gap-2">
                        <h3 id="pratinjau-libur" className="text-sm font-semibold">
                            {t('TesJadwal.genSkippedHolidays')}
                        </h3>
                        <ul className="flex flex-col gap-1 text-sm">
                            {preview.skippedHolidays.map((row) => (
                                <li key={row.date} className="flex items-start gap-2">
                                    <Icon name="calendar-block-01" className="mt-0.5 text-red-600 dark:text-red-400" />
                                    <span>
                                        {row.day}
                                        {row.note && <span className="text-muted-foreground"> · {row.note}</span>}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                {preview.skippedOverlaps.length > 0 && (
                    <section aria-labelledby="pratinjau-bentrok" className="flex flex-col gap-2">
                        <h3 id="pratinjau-bentrok" className="text-sm font-semibold">
                            {t('TesJadwal.genSkippedOverlaps')}
                        </h3>
                        <ul className="flex flex-col gap-1 text-sm">
                            {preview.skippedOverlaps.map((row, index) => (
                                <li key={index} className="flex items-start gap-2">
                                    <Icon name="alert-circle" className="mt-0.5 text-amber-600 dark:text-amber-400" />
                                    <span>
                                        {t('TesJadwal.genOverlapLine', [row.day, row.time, row.room, row.conflict])}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                {preview.count > 0 && (
                    <div className="flex flex-col gap-2 sm:flex-row sm:justify-end">
                        <Button
                            type="button"
                            disabled={stale || sending}
                            aria-busy={sending || undefined}
                            onClick={() => void create()}
                        >
                            <Icon
                                name={sending ? 'loading' : 'calendar-plus-01'}
                                className={sending ? 'animate-spin' : undefined}
                            />
                            {t('TesJadwal.genCreate', [numbers.format(preview.count)])}
                        </Button>
                    </div>
                )}
            </CardContent>
            {dialog}
        </Card>
    );
}
