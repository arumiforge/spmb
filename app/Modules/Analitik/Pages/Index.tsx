import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Area, CartesianGrid, ComposedChart, Line, XAxis, YAxis } from 'recharts';
import { z } from 'zod';

import { EmptyState, InputField, SpmbForm, SubmitButton, SwitchField, useSpmbForm } from '@/components/spmb';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import {
    CHART_BRAND,
    ChartContainer,
    ChartFigure,
    ChartLegend,
    ChartLegendContent,
    ChartTooltip,
    ChartTooltipContent,
    formatChartNumber,
    type ChartConfig,
} from '@/components/ui/chart';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { Breadcrumb, PageProps } from '@/types';

type TotalKey = 'today' | 'yesterday' | 'week' | 'month' | 'total';

export interface Day {
    date: string;
    /** "13 Desember 2026". */
    label: string;
    visitors: number;
    views: number;
}

/** Props of Analitik/Index (Modules\Analitik\Controllers\Pengunjung::index). Keep in step. */
export type AnalitikProps = PageProps<{
    title: string;
    description: string;
    breadcrumbs: Breadcrumb[];
    today: string;
    totals: Record<TotalKey, { visitors: number; views: number }>;
    daily: Day[];
    range: number;
    ranges: { days: number; label: string; url: string; active: boolean }[];
    chartSummary: string;
    pages: { path: string; name: string; views: number }[];
    /** pengaturan.sekolah: the settings card is shown (Pimpinan and others read only). */
    canSettings: boolean;
    settings: { showInFooter: boolean; retentionDays: number } | null;
    limits: { retentionMin: number; retentionMax: number };
    links: { action: string | null };
}>;

const TILES: { key: TotalKey; label: string }[] = [
    { key: 'today', label: 'Analitik.today' },
    { key: 'yesterday', label: 'Analitik.yesterday' },
    { key: 'week', label: 'Analitik.week' },
    { key: 'month', label: 'Analitik.month' },
    { key: 'total', label: 'Analitik.total' },
];

/**
 * Website → Pengunjung (D-106): visitors today, yesterday, 7 and 30 days and in total; visitors and page views per
 * day (7 / 30 / 90 days) with a table behind "Lihat sebagai tabel"; the most opened pages; how counting works; and,
 * for pengaturan.sekolah only, the settings (footer line, how long page numbers are kept).
 */
export default function Index() {
    const { totals, today, canSettings } = usePage<AnalitikProps>().props;
    const t = useT();
    const hasData = totals.total.views > 0;

    return (
        <div className="flex flex-col gap-6">
            <section aria-labelledby="pengunjung-ringkasan">
                <h2 id="pengunjung-ringkasan" className="sr-only">
                    {t('Analitik.tilesLabel')}
                </h2>
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 xl:grid-cols-5">
                    {TILES.map((tile) => (
                        <Card
                            key={tile.key}
                            className={cn(
                                'min-w-0 gap-1 py-4 sm:py-5',
                                tile.key === 'total' && 'col-span-2 sm:col-span-1',
                            )}
                            data-testid={`tile-${tile.key}`}
                        >
                            <CardContent className="flex flex-col gap-1 px-4 sm:px-5">
                                <p className="text-sm text-muted-foreground">{t(tile.label)}</p>
                                <p className="text-2xl font-semibold sm:text-3xl">
                                    {formatChartNumber(totals[tile.key].visitors)}
                                </p>
                                <p className="text-sm text-muted-foreground">{t('Analitik.visitorsUnit')}</p>
                                <p className="mt-2 text-sm">
                                    {t('Analitik.viewsCount', [formatChartNumber(totals[tile.key].views)])}
                                </p>
                                {tile.key === 'today' && <p className="text-xs text-muted-foreground">{today}</p>}
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </section>

            {!hasData && (
                <EmptyState
                    className="rounded-xl border bg-card"
                    icon="analytics-01:rounded-bulk"
                    title={t('Analitik.emptyTitle')}
                    description={t('Analitik.emptyText')}
                    data-testid="pengunjung-empty"
                />
            )}

            <div className="grid grid-cols-1 items-start gap-4 xl:grid-cols-3">
                <div className="flex min-w-0 flex-col gap-4 xl:col-span-2">
                    {hasData && <DailyCard />}
                    <HowCard />
                </div>
                <div className="flex min-w-0 flex-col gap-4">
                    {hasData && <PagesCard />}
                    {canSettings && <SettingsCard />}
                </div>
            </div>
        </div>
    );
}

Index.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

function DailyCard() {
    const { daily, ranges, chartSummary } = usePage<AnalitikProps>().props;
    const t = useT();
    const config: ChartConfig = {
        visitors: { label: t('Analitik.visitors'), color: CHART_BRAND },
        views: { label: t('Analitik.views'), theme: { light: 'oklch(0.45 0 0)', dark: 'oklch(0.78 0 0)' } },
    };
    const many = daily.length > 31;

    return (
        <Card className="min-w-0" data-testid="pengunjung-grafik">
            <CardHeader className="flex flex-wrap items-center justify-between gap-3">
                <CardTitle>
                    <h2 className="text-lg font-semibold">{t('Analitik.chartTitle')}</h2>
                </CardTitle>
                <nav
                    aria-label={t('Analitik.rangeLabel')}
                    className="inline-flex rounded-md border bg-background p-0.5"
                >
                    {ranges.map((range) => (
                        <Link
                            key={range.days}
                            href={range.url}
                            preserveScroll
                            aria-current={range.active ? 'page' : undefined}
                            className={cn(
                                'inline-flex min-h-9 items-center rounded-[5px] px-3 text-sm font-medium outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                range.active
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                            )}
                        >
                            {range.label}
                        </Link>
                    ))}
                </nav>
            </CardHeader>
            <CardContent>
                <ChartFigure
                    summary={chartSummary}
                    showTableLabel={t('Analitik.tableToggle')}
                    hideTableLabel={t('Analitik.tableHide')}
                    chart={
                        <ChartContainer config={config} height={320} data-testid="chart-pengunjung">
                            <ComposedChart data={daily} margin={{ top: 8, right: 8, bottom: 0, left: 0 }}>
                                <CartesianGrid vertical={false} />
                                <XAxis
                                    dataKey="date"
                                    tickLine={false}
                                    axisLine={false}
                                    minTickGap={24}
                                    interval="preserveStartEnd"
                                    tickFormatter={(date: string) => shortDate(date)}
                                />
                                <YAxis allowDecimals={false} tickLine={false} axisLine={false} width="auto" />
                                <ChartTooltip
                                    cursor={{ strokeWidth: 1 }}
                                    content={
                                        <ChartTooltipContent
                                            formatLabel={(_label, payload) =>
                                                (payload[0]?.payload as Day | undefined)?.label
                                            }
                                        />
                                    }
                                />
                                <ChartLegend
                                    verticalAlign="top"
                                    align="left"
                                    content={<ChartLegendContent className="pb-3" />}
                                />
                                <Area
                                    dataKey="visitors"
                                    type="monotone"
                                    stroke="var(--color-visitors)"
                                    strokeWidth={2}
                                    fill="var(--color-visitors)"
                                    fillOpacity={0.12}
                                    dot={false}
                                    activeDot={{ r: 4, strokeWidth: 2 }}
                                    isAnimationActive={false}
                                />
                                <Line
                                    dataKey="views"
                                    type="monotone"
                                    stroke="var(--color-views)"
                                    strokeWidth={2}
                                    dot={many ? false : { r: 3, strokeWidth: 0, fill: 'var(--color-views)' }}
                                    activeDot={{ r: 4, strokeWidth: 2 }}
                                    isAnimationActive={false}
                                />
                            </ComposedChart>
                        </ChartContainer>
                    }
                    table={
                        <div className="max-h-80 overflow-auto rounded-md border">
                            <Table>
                                <caption className="sr-only">{t('Analitik.chartTitle')}</caption>
                                <TableHeader className="sticky top-0 bg-muted">
                                    <TableRow>
                                        <TableHead className="whitespace-normal">{t('Analitik.colDate')}</TableHead>
                                        <TableHead className="text-end whitespace-normal">
                                            {t('Analitik.visitors')}
                                        </TableHead>
                                        <TableHead className="text-end whitespace-normal">
                                            {t('Analitik.views')}
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {[...daily].reverse().map((day) => (
                                        <TableRow key={day.date}>
                                            <TableHead
                                                scope="row"
                                                className="font-normal whitespace-normal text-foreground"
                                            >
                                                {day.label}
                                            </TableHead>
                                            <TableCell className="text-end tabular-nums">
                                                {formatChartNumber(day.visitors)}
                                            </TableCell>
                                            <TableCell className="text-end tabular-nums">
                                                {formatChartNumber(day.views)}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    }
                />
            </CardContent>
        </Card>
    );
}

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

/** "2026-12-13" → "13 Des" (axis ticks; the tooltip and table give the full date). */
export function shortDate(date: string): string {
    const [, month, day] = date.split('-').map(Number);

    return month ? `${day} ${MONTHS[month - 1]}` : date;
}

function PagesCard() {
    const { pages } = usePage<AnalitikProps>().props;
    const t = useT();
    const max = Math.max(1, ...pages.map((page) => page.views));

    return (
        <Card className="min-w-0" data-testid="pengunjung-halaman">
            <CardHeader>
                <CardTitle>
                    <h2 className="text-lg font-semibold">{t('Analitik.pagesTitle')}</h2>
                </CardTitle>
                <CardDescription>{t('Analitik.pagesIntro')}</CardDescription>
            </CardHeader>
            <CardContent>
                {pages.length === 0 ? (
                    <p className="text-sm text-muted-foreground">{t('Analitik.pagesEmpty')}</p>
                ) : (
                    <ol className="flex flex-col gap-4">
                        {pages.map((page) => (
                            <li key={page.path}>
                                <div className="flex items-baseline justify-between gap-3 text-sm">
                                    <span className="min-w-0">
                                        <span className="block truncate font-medium">{page.name}</span>
                                        <span className="block truncate text-xs text-muted-foreground" dir="ltr">
                                            {page.path}
                                        </span>
                                    </span>
                                    <span className="shrink-0 tabular-nums">
                                        {formatChartNumber(page.views)}
                                        <span className="sr-only"> {t('Analitik.colViews')}</span>
                                    </span>
                                </div>
                                <div className="mt-1.5 h-2 w-full rounded-full bg-muted" aria-hidden="true">
                                    <div
                                        className="h-2 rounded-full bg-primary"
                                        style={{ width: `${Math.max(2, Math.round((page.views / max) * 100))}%` }}
                                    />
                                </div>
                            </li>
                        ))}
                    </ol>
                )}
            </CardContent>
        </Card>
    );
}

function HowCard() {
    const { t: translations } = usePage<AnalitikProps>().props;
    const t = useT();
    const analitik = translations.Analitik;
    const items = analitik && typeof analitik === 'object' ? Object.values(analitik.howItems ?? {}) : [];

    return (
        <Card>
            <CardHeader>
                <CardTitle>
                    <h2 className="flex items-center gap-2 text-lg font-semibold">
                        <Icon name="security-check" className="size-5 text-primary" />
                        {t('Analitik.howTitle')}
                    </h2>
                </CardTitle>
            </CardHeader>
            <CardContent>
                <ul className="list-disc space-y-2 ps-5 text-sm">
                    {items.map((item, index) => (
                        <li key={index}>{String(item)}</li>
                    ))}
                </ul>
            </CardContent>
        </Card>
    );
}

/** The settings form's checks; the server checks the same range (Pengunjung::update). */
export function settingsSchema(t: ReturnType<typeof useT>, min: number, max: number) {
    return z.object({
        showInFooter: z.boolean(),
        retentionDays: z
            .string()
            .trim()
            .refine((value) => /^\d+$/.test(value) && Number(value) >= min && Number(value) <= max, {
                message: t('Analitik.retentionRange', [min, max]),
            }),
    });
}

function SettingsCard() {
    const { settings, limits, links } = usePage<AnalitikProps>().props;
    const t = useT();
    const form = useSpmbForm({
        schema: settingsSchema(t, limits.retentionMin, limits.retentionMax),
        defaultValues: {
            showInFooter: settings?.showInFooter ?? false,
            retentionDays: String(settings?.retentionDays ?? ''),
        },
    });

    if (!settings || !links.action) {
        return null;
    }

    return (
        <Card data-testid="pengunjung-pengaturan">
            <CardHeader>
                <CardTitle>
                    <h2 className="text-lg font-semibold">{t('Analitik.settingsTitle')}</h2>
                </CardTitle>
            </CardHeader>
            <CardContent>
                <SpmbForm form={form} action={links.action} className="flex flex-col gap-5">
                    <SwitchField
                        name="showInFooter"
                        label={t('Analitik.showInFooter')}
                        description={t('Analitik.showInFooterHelp')}
                    />
                    <InputField
                        name="retentionDays"
                        type="number"
                        inputMode="numeric"
                        label={t('Analitik.retentionDays')}
                        description={t('Analitik.retentionDaysHelp')}
                        required
                        className="sm:max-w-xs"
                    />
                    <div className="flex justify-end">
                        <SubmitButton className="w-full sm:w-auto">{t('Analitik.save')}</SubmitButton>
                    </div>
                </SpmbForm>
            </CardContent>
        </Card>
    );
}
