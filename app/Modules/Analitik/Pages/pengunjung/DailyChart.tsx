import { Area, AreaChart, CartesianGrid, XAxis, YAxis } from 'recharts';

import {
    CHART_BRAND,
    ChartContainer,
    ChartTooltip,
    ChartTooltipContent,
    type ChartConfig,
} from '@/components/ui/chart';
import { useT } from '@/lib/i18n';
import { formatNumber, useDocumentLanguage } from '@/lib/locale';

import { formatDay } from './dates';
import type { VisitorDay } from './types';

/** Up to this many days every point gets a dot; more would hide the line. */
const DOTS_UP_TO = 14;

/**
 * Visitors per day as one line with a light fill in the brand colour. Opened pages are a different scale, so they
 * stand in the tooltip and the table, not on a second axis.
 */
export function DailyChart({ days }: { days: VisitorDay[] }) {
    const t = useT();
    const { locale } = useDocumentLanguage();
    const config: ChartConfig = {
        visitors: { label: t('AnalitikAdmin.chart.visitors'), color: CHART_BRAND },
        views: { label: t('AnalitikAdmin.chart.views') },
    };

    return (
        <ChartContainer config={config} height={260} data-testid="chart-pengunjung">
            <AreaChart data={days} margin={{ top: 8, right: 12, bottom: 0, left: 0 }}>
                <CartesianGrid vertical={false} />
                <XAxis
                    dataKey="date"
                    tickLine={false}
                    axisLine={false}
                    tickMargin={8}
                    minTickGap={28}
                    tickFormatter={(value: string) => formatDay(value, locale, { day: 'numeric', month: 'short' })}
                />
                <YAxis
                    width="auto"
                    allowDecimals={false}
                    tickLine={false}
                    axisLine={false}
                    tickCount={5}
                    tickFormatter={(value: number) => formatNumber(value, locale)}
                />
                <ChartTooltip
                    content={({ active, payload, label }) => {
                        const first = payload[0];
                        const day = first?.payload as VisitorDay | undefined;

                        return (
                            <ChartTooltipContent
                                active={active}
                                label={label}
                                payload={
                                    first && day
                                        ? [
                                              first,
                                              { ...first, dataKey: 'views', value: day.views, color: 'transparent' },
                                          ]
                                        : payload
                                }
                                formatValue={(value) => formatNumber(value ?? 0, locale)}
                                formatLabel={() => (day ? formatDay(day.date, locale, { dateStyle: 'full' }) : label)}
                            />
                        );
                    }}
                />
                <Area
                    dataKey="visitors"
                    type="linear"
                    stroke="var(--color-visitors)"
                    strokeWidth={2}
                    fill="var(--color-visitors)"
                    fillOpacity={0.12}
                    dot={days.length <= DOTS_UP_TO ? { r: 4, fill: 'var(--color-visitors)', fillOpacity: 1 } : false}
                    activeDot={{ r: 5, stroke: 'var(--card)', strokeWidth: 2 }}
                    isAnimationActive={false}
                />
            </AreaChart>
        </ChartContainer>
    );
}
