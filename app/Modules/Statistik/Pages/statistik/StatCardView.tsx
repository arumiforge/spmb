import { Link } from '@inertiajs/react';

import { ChartFigure } from '@/components/ui/chart';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableFooter, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { BarsChart, ColumnsChart, StackedChart } from './charts';
import type { StatCard, StatRow, StatSwitch } from './types';

/**
 * One Statistik card (see StatistikReport for what each holds): a switch and the location trail, then a chart with
 * its table behind "Lihat sebagai tabel" (bars, columns, stacked) or a table with small bars in it (meter).
 */
export function StatCardView({ card }: { card: StatCard }) {
    const t = useT();
    const empty = card.total.value === 0;

    return (
        <Card id={card.id} className={cn('min-w-0 scroll-mt-20 gap-4', card.wide && 'xl:col-span-2 2xl:col-span-3')}>
            <CardHeader>
                <CardTitle>
                    <h3 className="text-base font-semibold">{card.title}</h3>
                </CardTitle>
                {card.intro && <CardDescription>{card.intro}</CardDescription>}
            </CardHeader>
            <CardContent className="flex min-w-0 flex-col gap-4">
                {card.switch && <ViewSwitch view={card.switch} />}
                {card.trail && <Trail trail={card.trail} label={t('Statistik.locationTrail')} />}

                {empty ? (
                    <p className="text-sm text-muted-foreground">{t('Statistik.noRows')}</p>
                ) : card.type === 'meter' ? (
                    <MeterTable card={card} />
                ) : (
                    <ChartFigure
                        summary={card.summary}
                        chart={
                            card.type === 'stacked' ? (
                                <StackedChart card={card} />
                            ) : card.type === 'columns' ? (
                                <ColumnsChart card={card} label={t('Statistik.colCount')} />
                            ) : (
                                <BarsChart card={card} label={t('Statistik.colCount')} />
                            )
                        }
                        note={card.hint}
                        table={card.type === 'stacked' ? <StackedTable card={card} /> : <RowsTable card={card} />}
                        showTableLabel={
                            card.type !== 'stacked' && card.rows.length > card.chartRows.length
                                ? t('Statistik.tableAll', [card.rows.length])
                                : t('Statistik.tableToggle')
                        }
                        hideTableLabel={t('Statistik.tableHide')}
                        // The location table holds the links to the next level: open from the start.
                        tableOpen={card.trail !== null}
                    />
                )}
            </CardContent>
        </Card>
    );
}

function ViewSwitch({ view }: { view: StatSwitch }) {
    return (
        <nav aria-label={view.label} className="flex flex-wrap items-center gap-2">
            <span className="text-sm text-muted-foreground" aria-hidden="true">
                {view.label}:
            </span>
            <span className="inline-flex flex-wrap rounded-md border bg-background p-0.5">
                {view.options.map((option) => (
                    <Link
                        key={option.url}
                        href={option.url}
                        preserveScroll
                        aria-current={option.active ? 'true' : undefined}
                        className={cn(
                            'inline-flex min-h-9 items-center rounded-[5px] px-3 text-sm font-medium outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                            option.active
                                ? 'bg-primary text-primary-foreground'
                                : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                        )}
                    >
                        {option.label}
                    </Link>
                ))}
            </span>
        </nav>
    );
}

function Trail({ trail, label }: { trail: NonNullable<StatCard['trail']>; label: string }) {
    return (
        <nav aria-label={label}>
            <ol className="flex flex-wrap items-center gap-1 text-sm">
                {trail.map((step, index) => (
                    <li key={`${index}-${step.label}`} className="flex items-center gap-1">
                        {index > 0 && (
                            <Icon name="arrow-right-01-round" flipRtl className="size-4 text-muted-foreground" />
                        )}
                        {step.url ? (
                            <Link href={step.url} preserveScroll className="font-medium text-primary hover:underline">
                                {step.label}
                            </Link>
                        ) : (
                            <span className="font-medium" aria-current="page">
                                {step.label}
                            </span>
                        )}
                    </li>
                ))}
            </ol>
        </nav>
    );
}

/** A small split (gender, wave, …): a table whose rows carry a thin bar in the brand colour. */
function MeterTable({ card }: { card: StatCard }) {
    const t = useT();
    const max = Math.max(1, ...card.rows.map((row) => row.value ?? 0));

    return (
        <table className="w-full text-sm" data-testid={`meter-${card.id}`}>
            <caption className="sr-only">{card.title}</caption>
            <thead className="text-xs text-muted-foreground">
                <tr>
                    <th scope="col" className="pb-2 text-start font-medium">
                        {card.labelHeader}
                    </th>
                    <th scope="col" className="ps-3 pb-2 text-end font-medium">
                        {t('Statistik.colCount')}
                    </th>
                    <th scope="col" className="ps-3 pb-2 text-end font-medium">
                        {t('Statistik.colPercent')}
                    </th>
                </tr>
            </thead>
            <tbody>
                {card.rows.map((row) => (
                    <tr key={row.label}>
                        <th scope="row" className="py-2 text-start font-normal">
                            <span>{row.label}</span>
                            <span className="mt-1.5 block h-2 w-full rounded-full bg-muted" aria-hidden="true">
                                <span
                                    className={cn(
                                        'block h-2 rounded-full',
                                        row.muted ? 'bg-muted-foreground/60' : 'bg-primary',
                                    )}
                                    style={{
                                        width: `${row.value ? Math.max(2, Math.round((row.value / max) * 100)) : 0}%`,
                                    }}
                                />
                            </span>
                        </th>
                        <td className="py-2 ps-3 text-end align-top whitespace-nowrap tabular-nums">{row.text}</td>
                        <td className="py-2 ps-3 text-end align-top whitespace-nowrap text-muted-foreground tabular-nums">
                            {row.percent}
                        </td>
                    </tr>
                ))}
            </tbody>
        </table>
    );
}

function RowLabel({ row }: { row: StatRow }) {
    return row.url ? (
        <Link href={row.url} preserveScroll className="font-medium text-primary hover:underline">
            {row.label}
        </Link>
    ) : (
        <>{row.label}</>
    );
}

function RowsTable({ card }: { card: StatCard }) {
    const t = useT();
    const note = card.noteHeader !== null;

    return (
        <div className="max-h-96 overflow-auto rounded-md border">
            <Table>
                <caption className="sr-only">{card.chartTitle}</caption>
                <TableHeader className="sticky top-0 bg-muted">
                    <TableRow>
                        <TableHead>{card.labelHeader}</TableHead>
                        {note && <TableHead>{card.noteHeader}</TableHead>}
                        <TableHead className="text-end">{t('Statistik.colCount')}</TableHead>
                        <TableHead className="text-end">{t('Statistik.colPercent')}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {card.rows.map((row, index) => (
                        <TableRow key={`${index}-${row.label}`}>
                            <TableHead
                                scope="row"
                                className="h-auto py-2 font-normal whitespace-normal text-foreground"
                            >
                                <RowLabel row={row} />
                            </TableHead>
                            {note && <TableCell className="whitespace-normal">{row.note}</TableCell>}
                            <TableCell className="text-end tabular-nums">{row.text}</TableCell>
                            <TableCell className="text-end tabular-nums">{row.percent}</TableCell>
                        </TableRow>
                    ))}
                </TableBody>
                <TableFooter>
                    <TableRow>
                        <TableHead scope="row" className="text-foreground">
                            {t('Statistik.rowTotal')}
                        </TableHead>
                        {note && <TableCell />}
                        <TableCell className="text-end tabular-nums">{card.total.text}</TableCell>
                        <TableCell className="text-end tabular-nums">100%</TableCell>
                    </TableRow>
                </TableFooter>
            </Table>
        </div>
    );
}

function StackedTable({ card }: { card: StatCard }) {
    const t = useT();

    return (
        <div className="max-h-96 overflow-auto rounded-md border">
            <Table>
                <caption className="sr-only">{card.chartTitle}</caption>
                <TableHeader className="sticky top-0 bg-muted">
                    <TableRow>
                        <TableHead>{card.labelHeader}</TableHead>
                        {(card.series ?? []).map((name) => (
                            <TableHead key={name} className="text-end">
                                {name}
                            </TableHead>
                        ))}
                        <TableHead className="text-end">{t('Statistik.colTotal')}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {(card.groups ?? []).map((group, index) => (
                        <TableRow key={`${index}-${group.label}`}>
                            <TableHead
                                scope="row"
                                className="h-auto py-2 font-normal whitespace-normal text-foreground"
                            >
                                {group.label}
                            </TableHead>
                            {group.cells.map((cell, cellIndex) => (
                                <TableCell key={cellIndex} className="text-end tabular-nums">
                                    {cell.text}
                                    {cell.percent !== '' && cell.value ? (
                                        <span className="text-xs text-muted-foreground"> ({cell.percent})</span>
                                    ) : null}
                                </TableCell>
                            ))}
                            <TableCell className="text-end font-medium tabular-nums">{group.total.text}</TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </div>
    );
}
