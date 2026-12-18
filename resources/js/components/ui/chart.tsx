import * as React from 'react';
import * as RechartsPrimitive from 'recharts';
import type { LegendPayload, TooltipContentProps, TooltipPayloadEntry } from 'recharts';

import { cn } from '@/lib/utils';

/**
 * Chart primitive in the shadcn style, on Recharts: a container that gives every series a CSS colour variable
 * (`--color-<key>`) from the theme, plus a tooltip, a legend and a figure with a text and table alternative.
 *
 * Colours come from theme tokens only (white label, D-075): the brand colour is `--primary`, which the root view
 * sets from the School.primaryColor setting, and the surfaces and inks follow the light or dark theme. A series
 * may also give its own light and dark value (`theme: { light, dark }`). Rules (dataviz): thin marks, solid
 * hairline grid, text in text tokens (never the series colour), a legend for two or more series, and every chart
 * readable without colour or hover (the figure's summary and its table).
 */

const THEMES = { light: '', dark: '.dark' } as const;

export type ChartConfig = Record<
    string,
    { label?: React.ReactNode } & (
        { color?: string; theme?: never } | { color?: never; theme: Record<keyof typeof THEMES, string> }
    )
>;

/** The surface a chart sits on (cards), used for the 2px gap between touching marks. */
export const CHART_SURFACE = 'var(--card)';
/** The brand colour from settings: the single series of a chart. */
export const CHART_BRAND = 'var(--primary)';
/** "Belum diisi", "Lainnya": groups that are not part of the story, a neutral grey in both themes. */
export const CHART_MUTED = 'color-mix(in oklch, var(--muted-foreground) 70%, var(--card))';

/**
 * Step `index` of `steps` on a one-hue ramp of the brand colour for ordered series (income ranges), as a light and a
 * dark value for a ChartConfig `theme`. The ramp keeps the brand's hue and chroma and steps the lightness: light mode
 * runs light (L 0.75) to dark (L 0.38), dark mode dim (L 0.50) to bright (L 0.87), so the step nearest zero recedes
 * towards the surface yet clears 2:1 against it, and neighbouring steps stay at least 0.06 apart up to seven steps
 * (checked with the dataviz validator for blue, green, red and amber brands).
 */
export function sequentialColor(index: number, steps: number): { light: string; dark: string } {
    const at = steps <= 1 ? 1 : index / (steps - 1);
    const light = (0.75 - 0.37 * at).toFixed(3);
    const dark = (0.5 + 0.37 * at).toFixed(3);

    return {
        light: `oklch(from ${CHART_BRAND} ${light} c h)`,
        dark: `oklch(from ${CHART_BRAND} ${dark} c h)`,
    };
}

interface ChartContextValue {
    config: ChartConfig;
}

const ChartContext = React.createContext<ChartContextValue | null>(null);

export function useChart(): ChartContextValue {
    const context = React.useContext(ChartContext);

    if (!context) {
        throw new Error('useChart must be used within a <ChartContainer />');
    }

    return context;
}

/** The CSS of one chart: `--color-<key>` per series, with the dark value under `.dark`. */
export function chartCss(id: string, config: ChartConfig): string {
    const entries = Object.entries(config).filter(([, item]) => item.theme || item.color);

    if (entries.length === 0) {
        return '';
    }

    return Object.entries(THEMES)
        .map(([theme, prefix]) => {
            const lines = entries
                .map(([key, item]) => {
                    const color = item.theme?.[theme as keyof typeof THEMES] ?? item.color;

                    return color ? `  --color-${key}: ${color};` : null;
                })
                .filter(Boolean)
                .join('\n');

            return `${prefix} [data-chart=${id}] {\n${lines}\n}`;
        })
        .join('\n');
}

export function ChartStyle({ id, config }: { id: string; config: ChartConfig }) {
    const css = chartCss(id, config);

    return css === '' ? null : <style dangerouslySetInnerHTML={{ __html: css }} />;
}

export interface ChartContainerProps extends React.ComponentProps<'div'> {
    config: ChartConfig;
    /** Height in px of the whole chart, axis labels included (no nested scroll). */
    height: number;
    children: React.ComponentProps<typeof RechartsPrimitive.ResponsiveContainer>['children'];
}

/**
 * The chart's box: series colours as CSS variables, Recharts' text and grid in the theme's inks, and a responsive
 * container that fills the width at a fixed height.
 */
export function ChartContainer({ id, className, children, config, height, style, ...props }: ChartContainerProps) {
    const uniqueId = React.useId();
    const chartId = `chart-${(id ?? uniqueId).replace(/[^a-zA-Z0-9_-]/g, '')}`;

    return (
        <ChartContext.Provider value={{ config }}>
            <div
                data-slot="chart"
                data-chart={chartId}
                style={{ height, ...style }}
                className={cn(
                    'w-full min-w-0 text-xs',
                    '[&_.recharts-cartesian-axis-tick_text]:fill-muted-foreground [&_.recharts-label]:fill-muted-foreground',
                    '[&_.recharts-cartesian-axis-line]:stroke-border [&_.recharts-cartesian-grid_line]:stroke-border',
                    '[&_.recharts-cartesian-axis-tick-line]:stroke-border',
                    '[&_.recharts-tooltip-cursor]:fill-muted/60 [&_.recharts-tooltip-cursor]:stroke-border',
                    '[&_.recharts-active-dot_.recharts-dot]:stroke-card [&_.recharts-dot[stroke="#fff"]]:stroke-card',
                    '[&_.recharts-layer]:outline-hidden [&_.recharts-sector]:outline-hidden [&_.recharts-surface]:outline-hidden',
                    className,
                )}
                {...props}
            >
                <ChartStyle id={chartId} config={config} />
                <RechartsPrimitive.ResponsiveContainer
                    width="100%"
                    height="100%"
                    initialDimension={{ width: 640, height }}
                >
                    {children}
                </RechartsPrimitive.ResponsiveContainer>
            </div>
        </ChartContext.Provider>
    );
}

export const ChartTooltip = RechartsPrimitive.Tooltip;

export interface ChartTooltipContentProps extends Partial<TooltipContentProps<number, string>> {
    /** Text of one value (e.g. "< 3" for a hidden small count, D-111); the number with dots by default. */
    formatValue?: (value: number | null | undefined, item: TooltipPayloadEntry) => React.ReactNode;
    /** Heading of the tooltip (the category or date); the axis label by default. */
    formatLabel?: (label: React.ReactNode, payload: readonly TooltipPayloadEntry[]) => React.ReactNode;
    hideLabel?: boolean;
    className?: string;
}

const numberFormat = new Intl.NumberFormat('id-ID');

export function formatChartNumber(value: number | null | undefined): string {
    return typeof value === 'number' ? numberFormat.format(value) : '';
}

/**
 * Tooltip body: the category first, then one row per series with the value in strong ink and the series name
 * after it, keyed by a short line in the series colour (dataviz: values lead, line keys, text in text tokens).
 */
export function ChartTooltipContent({
    active,
    payload,
    label,
    formatValue,
    formatLabel,
    hideLabel = false,
    className,
}: ChartTooltipContentProps) {
    const { config } = useChart();

    if (!active || !payload || payload.length === 0) {
        return null;
    }

    const heading = hideLabel ? null : formatLabel ? formatLabel(label as React.ReactNode, payload) : label;

    return (
        <div
            className={cn(
                'grid min-w-36 gap-1.5 rounded-lg border bg-popover px-3 py-2 text-xs text-popover-foreground shadow-md',
                className,
            )}
        >
            {heading !== null && heading !== undefined && heading !== '' && (
                <div className="font-medium text-muted-foreground">{heading}</div>
            )}
            <div className="grid gap-1">
                {payload.map((item, index) => {
                    const key = String(item.dataKey ?? item.name ?? index);
                    const name = config[key]?.label ?? item.name;
                    const color = item.color ?? `var(--color-${key})`;
                    const value = typeof item.value === 'number' ? item.value : null;

                    return (
                        <div key={key} className="flex items-center gap-2">
                            <span
                                aria-hidden="true"
                                className="h-0.5 w-3 shrink-0 rounded-full"
                                style={{ backgroundColor: color }}
                            />
                            <span className="font-semibold text-foreground tabular-nums">
                                {formatValue ? formatValue(value, item) : formatChartNumber(value)}
                            </span>
                            {name !== undefined && name !== null && name !== '' && (
                                <span className="text-muted-foreground">{name}</span>
                            )}
                        </div>
                    );
                })}
            </div>
        </div>
    );
}

export const ChartLegend = RechartsPrimitive.Legend;

export interface ChartLegendContentProps {
    payload?: readonly LegendPayload[];
    /** Swatch shape: a square for bars and areas, a line for lines (the legend mirrors the mark). */
    shape?: 'square' | 'line';
    className?: string;
}

/** Legend: a swatch in the series colour beside the name in text ink, in the order of the series. */
export function ChartLegendContent({ payload, shape = 'square', className }: ChartLegendContentProps) {
    const { config } = useChart();

    if (!payload || payload.length === 0) {
        return null;
    }

    return (
        <ul className={cn('flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-muted-foreground', className)}>
            {payload.map((item, index) => {
                const key = String(item.dataKey ?? item.value ?? index);
                const name = config[key]?.label ?? item.value;

                return (
                    <li key={key} className="flex items-center gap-1.5">
                        <span
                            aria-hidden="true"
                            className={cn(
                                'shrink-0',
                                shape === 'line' ? 'h-0.5 w-3 rounded-full' : 'size-2.5 rounded-[2px]',
                            )}
                            style={{ backgroundColor: item.color }}
                        />
                        <span>{name}</span>
                    </li>
                );
            })}
        </ul>
    );
}

export interface ChartFigureProps extends Omit<React.ComponentProps<'figure'>, 'children'> {
    /** One or two sentences that say what the chart shows (its text alternative for screen readers). */
    summary: string;
    /** The chart itself (a ChartContainer). Hidden from screen readers: the summary and the table carry it. */
    chart: React.ReactNode;
    /** The same numbers as a table. */
    table: React.ReactNode;
    /** Button text to show and hide the table, e.g. "Lihat sebagai tabel" / "Sembunyikan tabel". */
    showTableLabel: string;
    hideTableLabel: string;
    /** Open the table from the start (e.g. when it holds links the chart has not). */
    tableOpen?: boolean;
    /** Text under the chart (a hint), before the table button. */
    note?: React.ReactNode;
}

/**
 * A chart with its alternatives: the summary as the figure's caption for screen readers (the drawing itself is
 * hidden from them) and a button that shows the same numbers as a table.
 */
export function ChartFigure({
    summary,
    chart,
    table,
    showTableLabel,
    hideTableLabel,
    tableOpen = false,
    note,
    className,
    ...props
}: ChartFigureProps) {
    const [open, setOpen] = React.useState(tableOpen);
    const tableId = React.useId();

    return (
        <figure className={cn('flex min-w-0 flex-col gap-3', className)} {...props}>
            <div aria-hidden="true" className="min-w-0">
                {chart}
            </div>
            <figcaption className="sr-only">{summary}</figcaption>
            {note && <p className="text-sm text-muted-foreground">{note}</p>}
            <div>
                <button
                    type="button"
                    aria-expanded={open}
                    aria-controls={tableId}
                    onClick={() => setOpen((value) => !value)}
                    className="inline-flex min-h-9 items-center gap-1.5 rounded-md px-2 text-sm font-medium text-primary outline-none hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    {open ? hideTableLabel : showTableLabel}
                </button>
            </div>
            <div id={tableId} className="min-w-0" hidden={!open}>
                {table}
            </div>
        </figure>
    );
}
