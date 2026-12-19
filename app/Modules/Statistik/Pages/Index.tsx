import { router } from '@inertiajs/react';
import { useState, type FormEvent, type ReactNode } from 'react';

import { EmptyState } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { ChartFigure } from '@/components/ui/chart';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Icon, type IconName } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { formatNumber, useDocumentLanguage } from '@/lib/locale';

import { BarsChart } from './statistik/BarsChart';
import { CHART_TOP, chartSummary } from './statistik/summary';
import type { StatSection, StatValue, StatistikProps, TileKey } from './statistik/types';

/**
 * Statistik pendaftar (stage R16, D-111, D-262): counts of one academic year's registrations, as tiles and one bar
 * chart with a table per breakdown. Counts of one or two arrive from the server as "< 3"; the page never sees
 * the real number, names or any other personal data.
 */

const TILE_ICONS: Record<TileKey, IconName> = {
    total: 'user-multiple',
    active: 'clock-01',
    verified: 'checkmark-circle-02',
    cancelled: 'cancel-01',
    online: 'globe',
};

const TILE_NOTES: Partial<Record<TileKey, string>> = {
    total: 'Statistik.tiles.totalNote',
    active: 'Statistik.tiles.activeNote',
    online: 'Statistik.tiles.onlineNote',
};

const SELECT_CLASS =
    'h-11 w-full min-w-0 rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 md:text-sm';

function useFormatValue(): (value: StatValue) => string {
    const { locale } = useDocumentLanguage();

    return (value) => (typeof value === 'number' ? formatNumber(value, locale) : value);
}

function YearFilter({ url, years, year }: Pick<StatistikProps, 'url' | 'years' | 'year'>) {
    const t = useT();
    const [value, setValue] = useState(year?.id ?? years[0]?.value ?? '');

    const submit = (event: FormEvent) => {
        event.preventDefault();
        router.get(url, value === '' ? {} : { tahun: value }, { preserveScroll: true });
    };

    return (
        <form
            onSubmit={submit}
            data-testid="statistik-filter"
            aria-label={t('Statistik.filter.label')}
            className="flex flex-col gap-3 rounded-xl border bg-card p-4 sm:flex-row sm:items-end"
        >
            <div className="flex min-w-0 flex-1 flex-col gap-1.5 sm:max-w-xs">
                <label htmlFor="statistik-tahun" className="text-sm font-medium">
                    {t('Statistik.filter.year')}
                </label>
                <select
                    id="statistik-tahun"
                    name="tahun"
                    value={value}
                    onChange={(event) => setValue(event.target.value)}
                    className={SELECT_CLASS}
                    disabled={years.length === 0}
                >
                    {years.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </select>
            </div>
            <Button type="submit" className="h-11" disabled={years.length === 0}>
                <Icon name="filter" aria-hidden />
                {t('Statistik.filter.apply')}
            </Button>
        </form>
    );
}

function Tiles({ tiles }: Pick<StatistikProps, 'tiles'>) {
    const t = useT();
    const format = useFormatValue();

    return (
        <section aria-labelledby="statistik-ringkasan" className="flex flex-col gap-3">
            <h2 id="statistik-ringkasan" className="sr-only">
                {t('Statistik.tiles.label')}
            </h2>
            <ul className="grid grid-cols-1 gap-3 min-[400px]:grid-cols-2 lg:grid-cols-5">
                {tiles.map((tile) => {
                    const note = TILE_NOTES[tile.key];

                    return (
                        <li
                            key={tile.key}
                            data-testid={`tile-${tile.key}`}
                            className="flex items-start gap-3 rounded-xl border bg-card p-4"
                        >
                            <Icon
                                name={TILE_ICONS[tile.key]}
                                className="mt-0.5 size-6 shrink-0 text-primary"
                                aria-hidden
                            />
                            <span className="flex min-w-0 flex-col">
                                <span className="text-sm text-muted-foreground">
                                    {t(`Statistik.tiles.${tile.key}`)}
                                </span>
                                <span className="text-2xl font-semibold tabular-nums">
                                    {typeof tile.value === 'string' && (
                                        <span className="sr-only">{t('Statistik.small')}</span>
                                    )}
                                    <span aria-hidden={typeof tile.value === 'string' ? true : undefined}>
                                        {format(tile.value)}
                                    </span>
                                </span>
                                {note && <span className="text-xs text-muted-foreground">{t(note)}</span>}
                            </span>
                        </li>
                    );
                })}
            </ul>
        </section>
    );
}

function SectionTable({ section }: { section: StatSection }) {
    const t = useT();
    const format = useFormatValue();

    return (
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>{t(`Statistik.sections.${section.key}.header`)}</TableHead>
                    <TableHead className="w-24 text-end">{t('Statistik.count')}</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {section.rows.map((row) => (
                    <TableRow key={row.label}>
                        <TableCell
                            className={row.other ? 'whitespace-normal text-muted-foreground' : 'whitespace-normal'}
                        >
                            {row.label}
                        </TableCell>
                        <TableCell className="text-end tabular-nums">{format(row.value)}</TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}

function SectionCard({ section }: { section: StatSection }) {
    const t = useT();
    const format = useFormatValue();
    const title = t(`Statistik.sections.${section.key}.title`);
    const long = section.rows.length > CHART_TOP;
    const chartRows = long ? section.rows.slice(0, CHART_TOP) : section.rows;

    return (
        <Card data-testid={`statistik-${section.slug}`}>
            <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div className="flex min-w-0 flex-col gap-1.5">
                    <CardTitle className="text-base">
                        <h2>{title}</h2>
                    </CardTitle>
                    <CardDescription>{t(`Statistik.sections.${section.key}.intro`)}</CardDescription>
                </div>
                {section.downloadUrl !== null && (
                    <Button variant="outline" size="sm" asChild className="self-start">
                        <a
                            href={section.downloadUrl}
                            data-testid={`unduh-${section.slug}`}
                            aria-label={t('Statistik.downloadLabel', [title])}
                            download
                        >
                            <Icon name="download-04" aria-hidden />
                            {t('Statistik.download')}
                        </a>
                    </Button>
                )}
            </CardHeader>
            <CardContent>
                <ChartFigure
                    summary={chartSummary(title, section.rows, format, t)}
                    chart={
                        <BarsChart
                            rows={chartRows}
                            label={t('Statistik.count')}
                            format={format}
                            testId={`chart-${section.slug}`}
                        />
                    }
                    table={<SectionTable section={section} />}
                    showTableLabel={t('Statistik.chart.showTable')}
                    hideTableLabel={t('Statistik.chart.hideTable')}
                    note={long ? t('Statistik.chart.top', [CHART_TOP]) : undefined}
                />
            </CardContent>
        </Card>
    );
}

export default function Index({ url, years, year, empty, tiles, sections }: StatistikProps) {
    const t = useT();

    return (
        <div className="flex min-w-0 flex-col gap-6">
            <YearFilter key={year?.id ?? 'none'} url={url} years={years} year={year} />

            {year !== null && (
                <p className="text-sm text-muted-foreground" aria-live="polite">
                    {t('Statistik.filter.showing', [year.name])}
                </p>
            )}

            {year === null ? (
                <EmptyState
                    data-testid="statistik-empty"
                    icon="chart-column"
                    title={t('Statistik.noYear.title')}
                    description={t('Statistik.noYear.description')}
                />
            ) : (
                <>
                    <Tiles tiles={tiles} />

                    <div className="flex items-start gap-3 rounded-xl border border-dashed p-4 text-sm">
                        <Icon name="security-check" className="mt-0.5 size-5 shrink-0 text-primary" aria-hidden />
                        <p className="min-w-0">
                            <span className="font-medium">{t('Statistik.privacy.title')}. </span>
                            <span className="text-muted-foreground">{t('Statistik.privacy.text')}</span>
                        </p>
                    </div>

                    {empty ? (
                        <EmptyState
                            data-testid="statistik-empty"
                            icon="chart-column"
                            title={t('Statistik.empty.title')}
                            description={t('Statistik.empty.description')}
                        />
                    ) : (
                        <div className="grid min-w-0 grid-cols-1 gap-6 xl:grid-cols-2">
                            {sections.map((section) => (
                                <SectionCard key={section.slug} section={section} />
                            ))}
                        </div>
                    )}
                </>
            )}
        </div>
    );
}

Index.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
