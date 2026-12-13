import { router } from '@inertiajs/react';
import { Bar, BarChart, CartesianGrid, Cell, LabelList, XAxis, YAxis } from 'recharts';

import {
    CHART_BRAND,
    CHART_MUTED,
    CHART_SURFACE,
    ChartContainer,
    ChartLegend,
    ChartLegendContent,
    ChartTooltip,
    ChartTooltipContent,
    formatChartNumber,
    sequentialColor,
    type ChartConfig,
} from '@/components/ui/chart';

import type { StatCard, StatRow } from './types';

/** Long names are cut on the axis; the tooltip and the table keep them whole. */
export function shorten(text: string, max = 24): string {
    return text.length > max ? `${text.slice(0, max - 1).trimEnd()}…` : text;
}

interface Datum {
    label: string;
    value: number;
    text: string;
    url: string | null;
    muted: boolean;
    short: string;
}

function data(rows: StatRow[]): Datum[] {
    return rows.map((row) => ({
        label: row.label,
        // A hidden small count draws no bar; its "< 3" label and tooltip still show.
        value: row.value ?? 0,
        text: row.text,
        url: row.url,
        muted: row.muted,
        short: row.short ?? row.label,
    }));
}

const rowText = (_value: number | null | undefined, item: { payload?: unknown }) =>
    (item.payload as Datum | undefined)?.text ?? formatChartNumber(_value);

/**
 * Horizontal bars, one per group, in the brand colour ("Belum diisi" and "Lainnya" grey), the count at the tip.
 * Bars with a deeper level (location) open it when clicked.
 */
export function BarsChart({ card, label }: { card: StatCard; label: string }) {
    const rows = data(card.chartRows);
    const config: ChartConfig = { value: { label, color: CHART_BRAND } };
    const height = Math.max(160, rows.length * 34 + 40);

    return (
        <ChartContainer config={config} height={height} data-testid={`chart-${card.id}`}>
            <BarChart
                data={rows}
                layout="vertical"
                margin={{ top: 4, right: 48, bottom: 4, left: 4 }}
                barCategoryGap={6}
            >
                <CartesianGrid horizontal={false} />
                <XAxis type="number" allowDecimals={false} tickLine={false} axisLine={false} tickCount={5} />
                <YAxis
                    type="category"
                    dataKey="label"
                    width="auto"
                    tickLine={false}
                    axisLine={false}
                    interval={0}
                    tickFormatter={(value: string) => shorten(value)}
                />
                <ChartTooltip cursor={false} content={<ChartTooltipContent formatValue={rowText} />} />
                <Bar
                    dataKey="value"
                    maxBarSize={24}
                    radius={[0, 4, 4, 0]}
                    isAnimationActive={false}
                    onClick={(entry: { payload?: Datum }) => {
                        if (entry.payload?.url) {
                            router.visit(entry.payload.url, { preserveScroll: true });
                        }
                    }}
                >
                    {rows.map((row) => (
                        <Cell
                            key={row.label}
                            fill={row.muted ? CHART_MUTED : 'var(--color-value)'}
                            cursor={row.url ? 'pointer' : undefined}
                        />
                    ))}
                    <LabelList dataKey="text" position="right" className="fill-foreground" fontSize={12} />
                </Bar>
            </BarChart>
        </ChartContainer>
    );
}

/** Columns over time (per day or week), short dates on the axis; the full date in the tooltip. */
export function ColumnsChart({ card, label }: { card: StatCard; label: string }) {
    const rows = data(card.chartRows);
    const config: ChartConfig = { value: { label, color: CHART_BRAND } };

    return (
        <ChartContainer config={config} height={300} data-testid={`chart-${card.id}`}>
            <BarChart data={rows} margin={{ top: 8, right: 8, bottom: 4, left: 0 }} barCategoryGap={2}>
                <CartesianGrid vertical={false} />
                <XAxis dataKey="short" tickLine={false} axisLine={false} interval="preserveStartEnd" minTickGap={16} />
                <YAxis allowDecimals={false} tickLine={false} axisLine={false} width="auto" />
                <ChartTooltip
                    cursor={{ fillOpacity: 0.5 }}
                    content={
                        <ChartTooltipContent
                            formatValue={rowText}
                            formatLabel={(_label, payload) => (payload[0]?.payload as Datum | undefined)?.label}
                        />
                    }
                />
                <Bar
                    dataKey="value"
                    fill="var(--color-value)"
                    maxBarSize={24}
                    radius={[4, 4, 0, 0]}
                    isAnimationActive={false}
                />
            </BarChart>
        </ChartContainer>
    );
}

/**
 * Shares per group (wave, district): one 100% bar per group, the income ranges as a light-to-dark ramp of the
 * brand colour ("Belum diisi" grey), separated by a 2px gap in the card colour, with a legend above.
 */
export function StackedChart({ card }: { card: StatCard }) {
    const series = card.series ?? [];
    const groups = card.groups ?? [];
    const steps = card.blankLast ? series.length - 1 : series.length;
    const config: ChartConfig = Object.fromEntries(
        series.map((name, index) => [
            `s${index}`,
            card.blankLast && index === series.length - 1
                ? { label: name, color: CHART_MUTED }
                : { label: name, theme: sequentialColor(index, steps) },
        ]),
    );
    const rows = groups.map((group) => {
        const row: Record<string, number | string> = { label: group.label };
        group.cells.forEach((cell, index) => {
            row[`s${index}`] = cell.value ?? 0;
        });

        return row;
    });
    const cellOf = (item: { dataKey?: unknown; payload?: unknown }) => {
        const group = groups.find((g) => g.label === (item.payload as { label?: string } | undefined)?.label);
        const index = Number(String(item.dataKey ?? '').slice(1));

        return group?.cells[index];
    };
    const height = Math.max(240, 110 + groups.length * 40 + Math.ceil(series.length / 3) * 18);

    return (
        <ChartContainer config={config} height={height} data-testid={`chart-${card.id}`}>
            <BarChart
                data={rows}
                layout="vertical"
                stackOffset="expand"
                margin={{ top: 4, right: 16, bottom: 4, left: 4 }}
                barCategoryGap={8}
            >
                <CartesianGrid horizontal={false} />
                <XAxis
                    type="number"
                    tickLine={false}
                    axisLine={false}
                    domain={[0, 1]}
                    ticks={[0, 0.25, 0.5, 0.75, 1]}
                    tickFormatter={(value: number) => `${Math.round(value * 100)}%`}
                />
                <YAxis
                    type="category"
                    dataKey="label"
                    width="auto"
                    tickLine={false}
                    axisLine={false}
                    interval={0}
                    tickFormatter={(value: string) => shorten(value)}
                />
                <ChartTooltip
                    cursor={false}
                    content={
                        <ChartTooltipContent
                            formatValue={(_value, item) => {
                                const cell = cellOf(item);

                                return cell
                                    ? cell.percent && cell.value
                                        ? `${cell.text} (${cell.percent})`
                                        : cell.text
                                    : '';
                            }}
                        />
                    }
                />
                <ChartLegend verticalAlign="top" align="left" content={<ChartLegendContent className="pb-3" />} />
                {series.map((_name, index) => (
                    <Bar
                        key={index}
                        dataKey={`s${index}`}
                        name={series[index]}
                        stackId="a"
                        fill={`var(--color-s${index})`}
                        stroke={CHART_SURFACE}
                        strokeWidth={2}
                        maxBarSize={24}
                        isAnimationActive={false}
                    />
                ))}
            </BarChart>
        </ChartContainer>
    );
}
