import type { ReactNode } from 'react';

import { EmptyState } from '@/components/spmb';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { ChartFigure } from '@/components/ui/chart';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Icon, type IconName } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { formatNumber, useDocumentLanguage } from '@/lib/locale';
import { BarsChart } from '@modules/Statistik/Pages/statistik/BarsChart';

import { CounterSettings } from './pengunjung/CounterSettings';
import { DailyChart } from './pengunjung/DailyChart';
import { formatDay } from './pengunjung/dates';
import { RangeFilter } from './pengunjung/RangeFilter';
import type { PengunjungProps, VisitorBreakdown, VisitorDay } from './pengunjung/types';

/**
 * Pengunjung situs (stage R16, D-106, D-236, D-265): daily totals of the public website for a range in the address,
 * and the switch for the counter in its footer. Only totals exist; the page never sees anything about one visitor.
 */

const HOW = ['sum', 'today', 'excluded', 'privacy'] as const;

function useNumber(): (value: number | string) => string {
    const { locale } = useDocumentLanguage();

    return (value) => (typeof value === 'number' ? formatNumber(value, locale) : value);
}

function Change({ now, before, days }: { now: number; before: number; days: number }) {
    const t = useT();
    const format = useNumber();
    const difference = now - before;

    if (difference === 0) {
        return <>{t('AnalitikAdmin.tiles.same', [days])}</>;
    }

    return (
        <span className="inline-flex items-start gap-1">
            <Icon
                name={difference > 0 ? 'arrow-up-02-round' : 'arrow-down-02-round'}
                className="mt-px size-3.5 shrink-0"
                aria-hidden
            />
            <span>
                {t(difference > 0 ? 'AnalitikAdmin.tiles.up' : 'AnalitikAdmin.tiles.down', [
                    format(Math.abs(difference)),
                    days,
                ])}
            </span>
        </span>
    );
}

function Tiles({ today, totals, previous, range }: Pick<PengunjungProps, 'today' | 'totals' | 'previous' | 'range'>) {
    const t = useT();
    const format = useNumber();
    const inRange = t('AnalitikAdmin.tiles.inRange', [range.days]);
    const tiles: { key: string; icon: IconName; value: number; note?: string; before?: number }[] = [
        { key: 'visitorsToday', icon: 'user-multiple', value: today.visitors },
        { key: 'viewsToday', icon: 'view', value: today.views },
        { key: 'visitors', icon: 'user-multiple', value: totals.visitors, note: inRange, before: previous?.visitors },
        { key: 'views', icon: 'view', value: totals.views, note: inRange, before: previous?.views },
    ];

    return (
        <section aria-labelledby="pengunjung-ringkasan">
            <h2 id="pengunjung-ringkasan" className="sr-only">
                {t('AnalitikAdmin.tiles.label')}
            </h2>
            <ul className="grid grid-cols-1 gap-3 min-[400px]:grid-cols-2 xl:grid-cols-4">
                {tiles.map((tile) => (
                    <li
                        key={tile.key}
                        data-testid={`tile-${tile.key}`}
                        className="flex items-start gap-3 rounded-xl border bg-card p-4"
                    >
                        <Icon name={tile.icon} className="mt-0.5 size-6 shrink-0 text-primary" aria-hidden />
                        <div className="flex min-w-0 flex-col">
                            <span className="text-sm text-muted-foreground">
                                {t(`AnalitikAdmin.tiles.${tile.key}`)}
                            </span>
                            <span className="text-2xl font-semibold tabular-nums">{format(tile.value)}</span>
                            {tile.note && <span className="text-xs text-muted-foreground">{tile.note}</span>}
                            {tile.before !== undefined && (
                                <span className="text-xs text-muted-foreground" data-testid={`banding-${tile.key}`}>
                                    <Change now={tile.value} before={tile.before} days={range.days} />
                                </span>
                            )}
                        </div>
                    </li>
                ))}
            </ul>
        </section>
    );
}

function DailyTable({ days }: { days: VisitorDay[] }) {
    const t = useT();
    const format = useNumber();
    const { locale } = useDocumentLanguage();

    return (
        <div
            role="region"
            aria-label={t('AnalitikAdmin.chart.tableLabel')}
            tabIndex={0}
            className="max-h-96 overflow-y-auto rounded-md outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
        >
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>{t('AnalitikAdmin.chart.date')}</TableHead>
                        <TableHead className="text-end">{t('AnalitikAdmin.chart.visitors')}</TableHead>
                        <TableHead className="text-end whitespace-normal">{t('AnalitikAdmin.chart.views')}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {days.toReversed().map((day) => (
                        <TableRow key={day.date}>
                            <TableCell>
                                {formatDay(day.date, locale, { day: 'numeric', month: 'short', year: 'numeric' })}
                            </TableCell>
                            <TableCell className="text-end tabular-nums">{format(day.visitors)}</TableCell>
                            <TableCell className="text-end tabular-nums">{format(day.views)}</TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </div>
    );
}

function DailyCard({ days, totals }: Pick<PengunjungProps, 'days' | 'totals'>) {
    const t = useT();
    const format = useNumber();
    const { locale } = useDocumentLanguage();
    const busiest = days.reduce((best, day) => (day.visitors > best.visitors ? day : best));

    return (
        <Card data-testid="pengunjung-grafik">
            <CardHeader>
                <CardTitle className="text-base">
                    <h2>{t('AnalitikAdmin.chart.title')}</h2>
                </CardTitle>
                <CardDescription>{t('AnalitikAdmin.chart.intro')}</CardDescription>
            </CardHeader>
            <CardContent>
                <ChartFigure
                    summary={t('AnalitikAdmin.chart.summary', [
                        days.length,
                        format(totals.visitors),
                        format(totals.views),
                        formatDay(busiest.date, locale),
                        format(busiest.visitors),
                    ])}
                    chart={<DailyChart days={days} />}
                    table={<DailyTable days={days} />}
                    showTableLabel={t('AnalitikAdmin.chart.showTable')}
                    hideTableLabel={t('AnalitikAdmin.chart.hideTable')}
                />
            </CardContent>
        </Card>
    );
}

function BreakdownCard({ breakdown }: { breakdown: VisitorBreakdown }) {
    const t = useT();
    const format = useNumber();
    const { key, rows } = breakdown;
    const title = t(`AnalitikAdmin.sections.${key}.title`);
    const count = t(`AnalitikAdmin.sections.${key}.count`);
    const top = rows[0];

    return (
        <Card data-testid={`pengunjung-${key}`}>
            <CardHeader>
                <CardTitle className="text-base">
                    <h2>{title}</h2>
                </CardTitle>
                <CardDescription>{t(`AnalitikAdmin.sections.${key}.intro`)}</CardDescription>
            </CardHeader>
            <CardContent>
                {top === undefined ? (
                    <p className="text-sm text-muted-foreground">{t('AnalitikAdmin.breakdown.none')}</p>
                ) : (
                    <ChartFigure
                        summary={t('AnalitikAdmin.breakdown.summary', [title, top.label, format(top.value)])}
                        chart={<BarsChart rows={rows} label={count} format={format} testId={`chart-${key}`} />}
                        table={
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{t(`AnalitikAdmin.sections.${key}.header`)}</TableHead>
                                        <TableHead className="w-24 text-end">{count}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {rows.map((row) => (
                                        <TableRow key={row.label}>
                                            <TableCell className="break-words whitespace-normal">{row.label}</TableCell>
                                            <TableCell className="text-end tabular-nums">{format(row.value)}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        }
                        showTableLabel={t('AnalitikAdmin.chart.showTable')}
                        hideTableLabel={t('AnalitikAdmin.chart.hideTable')}
                    />
                )}
            </CardContent>
        </Card>
    );
}

export default function Pengunjung({
    url,
    range,
    recorded,
    empty,
    today,
    totals,
    previous,
    days,
    breakdowns,
    settings,
}: PengunjungProps) {
    const t = useT();
    const { locale } = useDocumentLanguage();

    return (
        <div className="flex min-w-0 flex-col gap-6">
            <RangeFilter key={`${range.key}-${range.fields.from}-${range.fields.until}`} url={url} range={range} />

            <p className="text-sm text-muted-foreground" aria-live="polite" data-testid="pengunjung-tampil">
                {t('AnalitikAdmin.range.showing', [
                    formatDay(range.from, locale),
                    formatDay(range.until, locale),
                    range.days,
                ])}
            </p>

            {recorded && <Tiles today={today} totals={totals} previous={previous} range={range} />}

            {empty ? (
                <EmptyState
                    data-testid="pengunjung-kosong"
                    icon="chart-increase"
                    title={t(recorded ? 'AnalitikAdmin.emptyRange.title' : 'AnalitikAdmin.empty.title')}
                    description={t(
                        recorded ? 'AnalitikAdmin.emptyRange.description' : 'AnalitikAdmin.empty.description',
                    )}
                />
            ) : (
                <>
                    <DailyCard days={days} totals={totals} />
                    <div className="grid min-w-0 grid-cols-1 gap-6 xl:grid-cols-2">
                        {breakdowns.map((breakdown) => (
                            <BreakdownCard key={breakdown.key} breakdown={breakdown} />
                        ))}
                    </div>
                </>
            )}

            <section
                aria-labelledby="pengunjung-cara"
                className="flex items-start gap-3 rounded-xl border border-dashed p-4 text-sm"
            >
                <Icon name="information-circle" className="mt-0.5 size-5 shrink-0 text-primary" aria-hidden />
                <div className="flex min-w-0 flex-col gap-2">
                    <h2 id="pengunjung-cara" className="font-medium">
                        {t('AnalitikAdmin.how.title')}
                    </h2>
                    <ul className="flex list-disc flex-col gap-1 ps-4 text-muted-foreground">
                        {HOW.map((line) => (
                            <li key={line}>{t(`AnalitikAdmin.how.${line}`)}</li>
                        ))}
                    </ul>
                </div>
            </section>

            {settings !== null && <CounterSettings settings={settings} />}
        </div>
    );
}

Pengunjung.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
