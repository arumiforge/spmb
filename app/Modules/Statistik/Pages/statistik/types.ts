import type { Breadcrumb, PageProps } from '@/types';

/** Props of Statistik/Index (Modules\Statistik\Controllers\Statistik::index). Keep in step. */

/** A count as shown: `value` is null for a group of 1–2 (shown as "< 3", D-111). */
export interface Amount {
    value: number | null;
    text: string;
}

export interface StatRow extends Amount {
    label: string;
    /** Second column (where the school is), or null. */
    note: string | null;
    /** The same page one level deeper (location drill-down), or null. */
    url: string | null;
    /** Short date under a column ("10 Nov"). */
    short: string | null;
    /** "Belum diisi" and "Lainnya": grey, not part of the story. */
    muted: boolean;
    /** "30%", or '' when hidden or the total is 0. */
    percent: string;
}

export interface StatCell extends Amount {
    percent: string;
}

export interface StatSwitch {
    label: string;
    options: { label: string; url: string; active: boolean }[];
}

export interface StatCard {
    id: string;
    title: string;
    intro: string | null;
    chartTitle: string;
    /** bars: horizontal bars; columns: over time; meter: a table with small bars; stacked: shares per group. */
    type: 'bars' | 'columns' | 'meter' | 'stacked';
    /** Spans the whole row. */
    wide: boolean;
    labelHeader: string;
    noteHeader: string | null;
    total: Amount;
    switch: StatSwitch | null;
    /** Location levels above the one shown; the last has no url. */
    trail: { label: string; url: string | null }[] | null;
    hint: string | null;
    rows: StatRow[];
    /** The rows the chart draws: the first 15 and one "Lainnya" row (unordered cards only). */
    chartRows: StatRow[];
    /** The chart's text alternative. */
    summary: string;
    /** Stacked cards only. */
    series?: string[];
    blankLast?: boolean;
    groups?: { label: string; cells: StatCell[]; total: Amount }[];
}

export interface StatSection {
    id: string;
    title: string;
    /** CSV of the section with the same filters, or null without laporan.export. */
    download: string | null;
    cards: StatCard[];
}

export interface StatFilter {
    year: string;
    /** '' (all), a wave id or 'tanpa'. */
    wave: string;
    status: string;
    years: string[];
    waves: { value: string; label: string }[];
    statuses: { value: string; label: string }[];
    /** View switches that stay when the filters change (kab, kec, sekolah, waktu, penghasilan). */
    keep: Record<string, string>;
    filtered: boolean;
    /** "Tahun ajaran 2027/2028 · Semua gelombang · …". */
    description: string;
}

export interface StatTile {
    key: 'total' | 'online' | 'offline' | 'complete';
    label: string;
    value: Amount;
    note: string;
}

export type StatistikProps = PageProps<{
    title: string;
    description: string;
    breadcrumbs: Breadcrumb[];
    filter: StatFilter;
    tiles: StatTile[];
    /** Empty while the chosen year has no applicants. */
    sections: StatSection[];
    links: { index: string };
}>;
