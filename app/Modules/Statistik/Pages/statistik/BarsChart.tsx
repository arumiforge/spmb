import { Bar, BarChart, CartesianGrid, Cell, LabelList, XAxis, YAxis } from 'recharts';

import {
    CHART_BRAND,
    CHART_MUTED,
    ChartContainer,
    ChartTooltip,
    ChartTooltipContent,
    type ChartConfig,
} from '@/components/ui/chart';

import type { StatRow } from './types';

interface Datum {
    label: string;
    value: number;
    text: string;
    other: boolean;
}

/** Long names are cut on the axis; the tooltip and the table keep them whole. */
function shorten(text: string, max = 22): string {
    return text.length > max ? `${text.slice(0, max - 1).trimEnd()}…` : text;
}

/**
 * Horizontal bars, one per group, in the brand colour ("Sekolah lain", "Belum diisi" grey), the count at the tip.
 * A hidden small count ("< 3") draws no bar; its text still shows at the axis.
 */
export function BarsChart({
    rows,
    label,
    format,
    testId,
}: {
    rows: StatRow[];
    label: string;
    format: (value: StatRow['value']) => string;
    testId: string;
}) {
    const data: Datum[] = rows.map((row) => ({
        label: row.label,
        value: typeof row.value === 'number' ? row.value : 0,
        text: format(row.value),
        other: row.other,
    }));
    const config: ChartConfig = { value: { label, color: CHART_BRAND } };

    return (
        <ChartContainer config={config} height={Math.max(120, data.length * 34 + 40)} data-testid={testId}>
            <BarChart
                data={data}
                layout="vertical"
                margin={{ top: 4, right: 40, bottom: 4, left: 4 }}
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
                <ChartTooltip
                    cursor={false}
                    content={
                        <ChartTooltipContent
                            formatValue={(_value, item) => (item.payload as Datum | undefined)?.text ?? ''}
                        />
                    }
                />
                <Bar dataKey="value" maxBarSize={24} radius={[0, 4, 4, 0]} isAnimationActive={false}>
                    {data.map((row) => (
                        <Cell key={row.label} fill={row.other ? CHART_MUTED : 'var(--color-value)'} />
                    ))}
                    <LabelList dataKey="text" position="right" className="fill-foreground" fontSize={12} />
                </Bar>
            </BarChart>
        </ChartContainer>
    );
}
