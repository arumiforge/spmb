/** Props of Statistik/Index (StatistikController). Counts of one or two arrive as the text "< 3" (D-111, D-262). */
export type StatValue = number | string;

export interface StatRow {
    label: string;
    value: StatValue;
    /** "Sekolah lain", "Wilayah lain", "Belum diisi": drawn in grey. */
    other: boolean;
}

export type SectionKey = 'wave' | 'classType' | 'status' | 'originSchool' | 'region';

export interface StatSection {
    slug: string;
    key: SectionKey;
    rows: StatRow[];
    downloadUrl: string | null;
}

export type TileKey = 'total' | 'active' | 'verified' | 'cancelled' | 'online';

export interface StatistikProps {
    url: string;
    years: { value: string; label: string }[];
    year: { id: string; name: string } | null;
    empty: boolean;
    tiles: { key: TileKey; value: StatValue }[];
    sections: StatSection[];
    canDownload: boolean;
}
