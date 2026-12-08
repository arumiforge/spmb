/**
 * Form field modes on the settings page (mirrors Modules\Pendaftaran\Libraries\FormFields): fields grouped by
 * section, and the rule that one parent/guardian name stays on the public form.
 */
export type FieldMode = 'required' | 'optional' | 'staff' | 'hidden';

export const FIELD_MODES: FieldMode[] = ['required', 'optional', 'staff', 'hidden'];

/** Modes that put a field on the public form. */
export const PUBLIC_MODES: FieldMode[] = ['required', 'optional'];

export interface FormFieldInfo {
    key: string;
    label: string;
    section: string;
    /** Always required; no choice. */
    core: boolean;
    /** Modes the school may choose (empty for core fields). */
    modes: FieldMode[];
    default: FieldMode;
}

export interface FieldSection {
    key: string;
    fields: FormFieldInfo[];
}

/** Fields per section, sections in the given order, empty sections left out. */
export function groupFields(fields: FormFieldInfo[], sections: string[]): FieldSection[] {
    return sections
        .map((key) => ({ key, fields: fields.filter((field) => field.section === key) }))
        .filter((section) => section.fields.length > 0);
}

/** True when none of the parent/guardian names would be on the public form (FormFields::check). */
export function parentNameMissing(modes: Record<string, string>, parentNames: string[]): boolean {
    return !parentNames.some((name) => (PUBLIC_MODES as string[]).includes(modes[name] ?? ''));
}

/** Mode of every configurable field: the saved one, else the field's default. */
export function initialModes(fields: FormFieldInfo[], saved: Record<string, string>): Record<string, FieldMode> {
    const modes: Record<string, FieldMode> = {};

    for (const field of fields) {
        if (field.core) continue;
        const value = saved[field.key] as FieldMode | undefined;
        modes[field.key] = value && field.modes.includes(value) ? value : field.default;
    }

    return modes;
}

/** How many configurable fields use each mode (summary under the section title). */
export function countModes(modes: Record<string, string>): Record<FieldMode, number> {
    const counts: Record<FieldMode, number> = { required: 0, optional: 0, staff: 0, hidden: 0 };

    for (const mode of Object.values(modes)) {
        if (mode in counts) counts[mode as FieldMode]++;
    }

    return counts;
}
