import type { TableResult } from '@/lib/table-query';
import type { PageProps } from '@/types';

import type { Option } from '../types';

/** One row of the staff list (Pendaftar::listRow). Status codes are shown with StatusBadge. */
export interface RegistrationRow {
    id: number;
    number: string;
    name: string;
    /** Masked NISN ("NISN ••••••6789") or the date of birth when there is no NISN. */
    secondLine: string;
    className: string;
    waveName: string;
    method: string;
    status: string;
    documentStatus: string;
    testStatus: string;
    possibleDuplicate: boolean;
    registeredAt: string;
    url: string;
}

export type IndexProps = PageProps<{
    registrations: TableResult<RegistrationRow>;
    years: Array<{ id: number; code: string; isCurrent: boolean }>;
    year: { id: number; code: string } | null;
    options: { classes: Option[]; waves: Option[] };
    /** Columns and filters of switched-on modules (Berkas, Tes). */
    show: { documents: boolean; test: boolean };
    links: { index: string; create: string | null; export: string | null };
}>;
