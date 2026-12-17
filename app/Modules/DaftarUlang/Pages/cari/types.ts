import type { PageProps } from '@/types';

/** Props of `DaftarUlang/Cari` (Modules\DaftarUlang\Controllers\Cari). Keep in step. */
export interface InProgressRow {
    id: number;
    number: string;
    name: string;
    className: string;
    waveName: string;
    startedAt: string | null;
    url: string;
}

export interface CariProps {
    inProgress: InProgressRow[];
    limits: { input: number };
    links: { find: string };
}

export type CariPageProps = PageProps<CariProps>;
