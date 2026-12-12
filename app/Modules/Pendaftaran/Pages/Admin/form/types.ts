import type { DaftarStatement } from '../../daftar/types';

import type { PageProps } from '@/types';

/**
 * Props of the staff form `Pendaftaran/Admin/Form` (overhaul stage 8): the backup form (D-119) and the
 * correction of a registration. Written by hand: keep in step with
 * Modules\Pendaftaran\Controllers\Admin\PendaftarForm::render().
 *
 * Posted names are those of the public form (FormFields keys, has_guardian, origin_school_id, region codes,
 * class_type_id, method, statements) plus wave_id and notes; the server answers problems in `errors` under
 * the same names.
 */

/** How the staff form asks a field: like the public form, plus `staff` (only staff fill it in; never required). */
export type StaffFieldMode = 'required' | 'optional' | 'staff';

export interface StaffWave {
    id: number;
    /** "Gelombang 1 (Ditutup)". */
    label: string;
    /** WaveResolver status: belum_dibuka, aktif, ditutup, selesai. */
    status: string;
}

export interface StaffClass {
    id: number;
    code: number;
    name: string;
}

export type StaffFormProps = PageProps<{
    title: string;
    description: string;
    mode: 'create' | 'edit';
    /** The registration being corrected (edit), null on the backup form. */
    registration: { id: number; number: string; name: string; className: string; waveName: string } | null;
    /** FormFields keys on the staff forms with their mode, in form order. */
    fields: Record<string, StaffFieldMode>;
    /** Start values of every posted name (filled in for edit; class, wave and method defaults for create). */
    values: Record<string, string>;
    /** Active classes (create only). */
    classes: StaffClass[];
    /** Active statements, those for every class first (create only, D-116). */
    statements: DaftarStatement[];
    /** Every wave of the current year (create only); the default is in values.wave_id. */
    waves: StaffWave[];
    links: {
        save: string;
        back: string;
        /** The public form /daftar (create only). */
        publicForm: string | null;
        schoolSearch: string;
        regionChildren: string | null;
    };
}>;
