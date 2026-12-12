import { validateStep, type FormValues, type Translate } from '../../daftar/schema';
import { allRequiredTicked, statementsFor } from '../../daftar/statements';
import type { DaftarFields, DaftarStatement } from '../../daftar/types';

import type { StaffFieldMode } from './types';

export const NOTES_MAX = 1000;

/** The staff modes as the public form's field components know them: staff-only fields are optional. */
export function publicModes(fields: Record<string, StaffFieldMode>): DaftarFields {
    return Object.fromEntries(
        Object.entries(fields).map(([key, mode]) => [key, mode === 'required' ? 'required' : 'optional']),
    );
}

export interface StaffCheckContext {
    fields: DaftarFields;
    t: Translate;
    regionPicker: boolean;
    mode: 'create' | 'edit';
    statements: DaftarStatement[];
    ticked: ReadonlySet<number>;
    today?: Date;
}

/**
 * Problems of the whole staff form as field → message: the public form's checks of every section, the
 * method, and on the backup form the class, the wave and the required statements (D-116).
 */
export function validateStaffForm(values: FormValues, context: StaffCheckContext): Record<string, string> {
    const { t } = context;
    const step = { fields: context.fields, t, regionPicker: context.regionPicker, today: context.today };
    const problems: Record<string, string> = {};

    if (context.mode === 'create') {
        if (!values.class_type_id) {
            problems.class_type_id = t('Daftar.class.required');
        }
        if (!values.wave_id) {
            problems.wave_id = t('PendaftarForm.errors.wave');
        }
    }
    if (values.method !== 'mandiri' && values.method !== 'dibantu') {
        problems.method = t('Daftar.method.required');
    }

    for (const phase of ['identitas', 'sekolah', 'ortu'] as const) {
        Object.assign(problems, validateStep(phase, values, step));
    }

    if (context.mode === 'create' && values.class_type_id) {
        const shown = statementsFor(values.class_type_id, context.statements);
        if (!allRequiredTicked(shown, context.ticked)) {
            problems.statements = t('PendaftarForm.errors.statements');
        }
    }
    if ((values.notes ?? '').trim().length > NOTES_MAX) {
        problems.notes = t('PendaftarForm.errors.notesLong');
    }

    return problems;
}

/**
 * The values to post: guardian fields emptied without a guardian (D-107), and on the backup form the ids of
 * the ticked statements shown for the class.
 */
export function staffPayload(
    values: FormValues,
    fields: DaftarFields,
    mode: 'create' | 'edit',
    statements: DaftarStatement[],
    ticked: ReadonlySet<number>,
): Record<string, unknown> {
    const data: Record<string, unknown> = { ...values };
    if (values.has_guardian !== '1') {
        for (const key of Object.keys(fields)) {
            if (key.startsWith('guardian_')) {
                data[key] = '';
            }
        }
    }
    if (mode === 'create') {
        data.statements = statementsFor(values.class_type_id, statements)
            .filter((statement) => ticked.has(statement.id))
            .map((statement) => statement.id);
    } else {
        delete data.class_type_id;
        delete data.wave_id;
    }

    return data;
}
