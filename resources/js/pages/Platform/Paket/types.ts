import type { Breadcrumb } from '@/types';

/** Props of the "Paket" pages, written by hand from App\Central\Billing\Http\Plans\PlanController. */

export type PlanPeriod = 'monthly' | 'yearly' | 'academic_year';
export type LimitKind = 'count' | 'list' | 'flag';
export type LimitValue = number | boolean | string[] | null;

export interface PlanRow {
    id: string;
    code: string;
    name: string;
    description: string | null;
    /** numeric(14,2) as a string, e.g. "1500000.00". */
    price: string;
    period: PlanPeriod;
    sortOrder: number;
    retired: boolean;
    retiredAt: string | null;
    /** Schools whose plan this is. */
    schools: number;
}

export interface LimitField {
    /** Short key without "plan.", e.g. "applicants_per_year". */
    key: string;
    kind: LimitKind;
    default: LimitValue;
    options: { value: string; label: string }[];
}

export interface IndexProps {
    plans: PlanRow[];
    breadcrumbs: Breadcrumb[];
}

export interface FormProps {
    plan: Omit<PlanRow, 'retiredAt' | 'schools'> | null;
    /** Stored value (or default) per short key. */
    limits: Record<string, LimitValue>;
    limitFields: LimitField[];
    periods: PlanPeriod[];
    breadcrumbs: Breadcrumb[];
}
