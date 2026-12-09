import type { DaftarFields } from './types';

/**
 * Steps of the public registration form (D-107, D-115): the class choice comes first, then five steps.
 * Pure helpers, shared by the page and its tests.
 */
export const STEPS = ['identitas', 'sekolah', 'ortu', 'berkas', 'konfirmasi'] as const;

export type StepId = (typeof STEPS)[number];

/** Where the form is: choosing the class, or one of the steps. */
export type Phase = 'class' | StepId;

export const PHASES: readonly Phase[] = ['class', ...STEPS];

export function isPhase(value: unknown): value is Phase {
    return typeof value === 'string' && (PHASES as readonly string[]).includes(value);
}

/** FormFields sections (Modules\Pendaftaran\Libraries\FormFields::FIELDS); keep in step with the registry. */
export type Section = 'student' | 'address' | 'parents' | 'contact' | 'school';

const SECTION_OF: Record<string, Section> = {
    full_name: 'student',
    gender: 'student',
    birth_place: 'student',
    birth_date: 'student',
    nisn: 'student',
    nik: 'student',
    kk_number: 'student',
    religion: 'student',
    child_order: 'student',
    siblings_count: 'student',
    phone: 'student',
    achievements: 'student',
    address: 'address',
    rt: 'address',
    rw: 'address',
    village: 'address',
    district: 'address',
    regency: 'address',
    province: 'address',
    postal_code: 'address',
    father_name: 'parents',
    father_nik: 'parents',
    father_phone: 'parents',
    mother_name: 'parents',
    mother_nik: 'parents',
    mother_phone: 'parents',
    guardian_name: 'parents',
    guardian_relation: 'parents',
    guardian_nik: 'parents',
    guardian_phone: 'parents',
    contact_phone: 'contact',
    contact_phone_owner: 'contact',
    alt_phone: 'contact',
    contact_email: 'contact',
    origin_school_name: 'school',
    graduation_year: 'school',
};

/** Section of a field key; keys the registry gains later fall into the student section. */
export function sectionOf(key: string): Section {
    return SECTION_OF[key] ?? 'student';
}

const STEP_OF_SECTION: Record<Section, StepId> = {
    student: 'identitas',
    address: 'identitas',
    school: 'sekolah',
    parents: 'ortu',
    contact: 'ortu',
};

/** Region levels, top down; each has a name field (FormFields key) and a code field (set by the picker). */
export const REGION_LEVELS = ['province', 'regency', 'district', 'village'] as const;

export type RegionLevel = (typeof REGION_LEVELS)[number];

export const regionCode = (level: RegionLevel) => `${level}_code` as const;

/** Field keys of a section that the form shows, in form order. */
export function sectionFields(fields: DaftarFields, section: Section): string[] {
    return Object.keys(fields).filter((key) => sectionOf(key) === section);
}

/** Field keys the form shows on a step (berkas and konfirmasi hold none). */
export function stepFields(fields: DaftarFields, step: Phase): string[] {
    if (step === 'class' || step === 'berkas' || step === 'konfirmasi') {
        return [];
    }

    return Object.keys(fields).filter((key) => STEP_OF_SECTION[sectionOf(key)] === step);
}

/** Values the form keeps besides the FormFields keys, with their start values. */
export const EXTRA_DEFAULTS = {
    class_type_id: '',
    method: '',
    has_guardian: '0',
    origin_school_id: '',
    province_code: '',
    regency_code: '',
    district_code: '',
    village_code: '',
} as const;

/** The phase that holds an error key from the server (`statements`, `documents.5`, `province_code`, …). */
export function phaseOfErrorKey(key: string): Phase | null {
    const root = key.split('.')[0] ?? key;

    if (root === 'class_type_id' || root === 'method') {
        return 'class';
    }
    if (root === 'statements') {
        return 'konfirmasi';
    }
    if (root === 'documents') {
        return 'berkas';
    }
    if (root === 'origin_school_id' || root === 'origin_school_npsn' || root === 'origin_school_type') {
        return 'sekolah';
    }
    if (root === 'has_guardian') {
        return 'ortu';
    }
    if ((REGION_LEVELS as readonly string[]).some((level) => root === `${level}_code`)) {
        return 'identitas';
    }
    if (root in SECTION_OF) {
        return STEP_OF_SECTION[SECTION_OF[root] as Section];
    }

    return null;
}

/** The earliest phase holding one of the errors, or null when none of them belongs to a phase. */
export function firstErrorPhase(errors: Record<string, unknown> | null | undefined): Phase | null {
    let best: number | null = null;

    for (const [key, value] of Object.entries(errors ?? {})) {
        if (!value) {
            continue;
        }
        const phase = phaseOfErrorKey(key);
        if (phase === null) {
            continue;
        }
        const index = PHASES.indexOf(phase);
        if (best === null || index < best) {
            best = index;
        }
    }

    return best === null ? null : (PHASES[best] ?? null);
}
