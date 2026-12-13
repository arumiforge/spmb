import type { TableResult } from '@/lib/table-query';
import type { SharedProps } from '@/types';

/** One school of Referensi/Sekolah (Modules\Referensi\Controllers\Sekolah::row()). */
export interface SchoolRow {
    id: number;
    npsn: string;
    name: string;
    level: string;
    ownership: string;
    province: string;
    regency: string;
    district: string;
    village: string;
    address: string;
    /** "Kec. Jati, Kab. Kudus". */
    place: string;
    source: string;
    active: boolean;
    /** Registrations that chose the school. */
    usedBy: number;
    links: { edit: string; toggle: string };
}

export interface SekolahProps extends SharedProps {
    schools: TableResult<SchoolRow>;
    /** The school whose dialog opens (`…/ubah`), 'new' for the add dialog (`…/tambah`). */
    editing: SchoolRow | 'new' | null;
    options: { levels: string[]; provinces: string[]; regencies: string[] };
    defaults: { province: string };
    unmapped: number;
    links: {
        index: string;
        create: string;
        import: string;
        others: string;
        address: string;
        /** Region search (GET /wilayah/cari); null while the region list is not loaded. */
        regionSearch: string | null;
    };
}

/** An answer of GET /wilayah/cari (Modules\Referensi\Models\RegionModel::describe()). */
export interface RegionHit {
    code: string;
    level: number;
    name: string;
    path: string;
    kind: string | null;
    names: { province: string | null; regency: string | null; district: string | null; village: string | null };
}

/** An answer of GET /sekolah-asal/cari (Modules\Referensi\Models\SchoolModel::search()). */
export interface SchoolHit {
    id: number;
    npsn: string | null;
    name: string;
    level: string;
    label: string;
}

export type Translate = (
    key: string,
    replacements?: Record<string, string | number> | Array<string | number>,
) => string;
