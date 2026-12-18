/** Page props of the registration-setup list pages (D-224); row shapes come from the module's Data classes. */
type AcademicYearData = App.Modules.Pengaturan.Data.AcademicYearData;
type ClassStatementData = App.Modules.Pengaturan.Data.ClassStatementData;
type ClassTypeData = App.Modules.Pengaturan.Data.ClassTypeData;
type RegistrationWaveData = App.Modules.Pengaturan.Data.RegistrationWaveData;

export type { AcademicYearData, ClassStatementData, ClassTypeData, RegistrationWaveData };

interface PageBase {
    title: string;
    description: string;
    breadcrumbs: { label: string; url?: string }[];
}

export interface Option {
    value: string;
    label: string;
}

export interface TahunAjaranProps extends PageBase {
    years: AcademicYearData[];
    statusOptions: Option[];
    suggestedCode: string;
}

export type ClassRow = ClassTypeData & { statementsCount: number };

export interface KelasProps extends PageBase {
    classes: ClassRow[];
    statements: ClassStatementData[];
}

export interface WaveYear {
    id: number;
    code: string;
    name: string;
    isCurrent: boolean;
}

export interface GelombangProps extends PageBase {
    years: WaveYear[];
    selectedYearId: number | null;
    waves: RegistrationWaveData[];
    quotaModeOptions: Option[];
    timezone: { zone: string; short: string };
    yearsUrl: string;
}

/** A text in three languages as TranslationFields edits it. */
export interface Translated {
    id: string;
    en: string;
    ar: string;
}

export function translated(id: string | null | undefined, en?: string | null, ar?: string | null): Translated {
    return { id: id ?? '', en: en ?? '', ar: ar ?? '' };
}
