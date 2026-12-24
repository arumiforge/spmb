import type { SharedProps } from '@/types';
import type { StatRow } from '@modules/Statistik/Pages/statistik/types';
import type { SettingFieldMeta } from '@modules/Pengaturan/components/types';

/** Mirrors App\Modules\Analitik\Staff\Http\Controllers\PengunjungController. */
export interface VisitorDay {
    /** The day as YYYY-MM-DD, in the school's time zone. */
    date: string;
    visitors: number;
    views: number;
}

export interface VisitorTotals {
    visitors: number;
    views: number;
}

export interface VisitorRange {
    key: string;
    presets: string[];
    from: string;
    until: string;
    today: string;
    days: number;
    fields: { from: string; until: string };
    error: string | null;
}

export interface VisitorBreakdown {
    key: 'page' | 'referrer' | 'device' | 'language';
    rows: StatRow[];
}

export interface VisitorSettings {
    fields: SettingFieldMeta[];
    values: Record<string, unknown>;
    action: string;
}

export interface PengunjungProps extends SharedProps {
    title: string;
    description: string;
    url: string;
    range: VisitorRange;
    /** Whether a visit was ever counted. */
    recorded: boolean;
    /** Whether the range has no visits. */
    empty: boolean;
    today: VisitorTotals;
    totals: VisitorTotals;
    /** Totals of the equally long period before the range; null when it cannot be compared. */
    previous: VisitorTotals | null;
    days: VisitorDay[];
    breakdowns: VisitorBreakdown[];
    /** Null for staff who may only read the numbers. */
    settings: VisitorSettings | null;
}
