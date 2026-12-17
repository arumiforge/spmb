import type { TableResult } from '@/lib/table-query';
import type { PageProps } from '@/types';

/** One row of Data Daftar Ulang (Modules\DaftarUlang\Controllers\Data::row). Status codes go to StatusBadge. */
export interface ReregistrationRow {
    id: number;
    number: string;
    name: string;
    /** The class the child was accepted into. */
    className: string;
    waveName: string;
    /** Re-registration status (Status.reregistration). */
    status: string;
    administrationStatus: string;
    /** Status only; answers and income are never sent (D-126). */
    interviewStatus: string;
    paymentStatus: string;
    equipmentStatus: string;
    /** "2 Januari 2027, 08.00 WIB", or null when not confirmed. */
    confirmedAt: string | null;
    proofNumber: string | null;
    /** The workspace (users with daftar-ulang.proses), else null. */
    url: string | null;
}

export interface Option {
    value: string;
    label: string;
}

export interface ReregistrationCounts {
    total: number;
    interviewDone: number;
    /** Every re-registration status with its count and the list filtered by it. */
    statuses: Array<{ value: string; count: number; url: string }>;
}

export type DataProps = PageProps<{
    reregistrations: TableResult<ReregistrationRow>;
    counts: ReregistrationCounts;
    years: Array<{ id: number; code: string; isCurrent: boolean }>;
    year: { id: number; code: string } | null;
    options: { waves: Option[]; classes: Option[] };
    links: { index: string; export: string; lookup: string | null };
}>;
