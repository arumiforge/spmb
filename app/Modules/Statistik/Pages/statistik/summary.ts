import type { TFunction } from '@/lib/i18n';

import type { StatRow, StatValue } from './types';

/** Bars drawn for the long breakdowns (origin school, region); the table always lists every group. */
export const CHART_TOP = 10;

/** "Per gelombang. Terbanyak: Gelombang 1 (12)." for screen readers; hidden counts never count as the largest. */
export function chartSummary(
    title: string,
    rows: StatRow[],
    format: (value: StatValue) => string,
    t: TFunction,
): string {
    const top = rows.reduce<StatRow | null>(
        (best, row) =>
            typeof row.value === 'number' && row.value > 0 && (best === null || row.value > (best.value as number))
                ? row
                : best,
        null,
    );

    return top === null
        ? t('Statistik.chart.summaryNone', [title])
        : t('Statistik.chart.summary', [title, top.label, format(top.value)]);
}
