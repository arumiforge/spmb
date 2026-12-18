import { z } from 'zod';

/** One `platform.*` setting as App\Central\Settings\PlatformSettingsForm sends it. */
export interface PlatformSettingField {
    /** Key inside the group (`platform.<group>.<name>`); the form field is `values.<name>`. */
    name: string;
    key: string;
    label: string;
    hint: string | null;
    /** App\Platform\Settings\Contracts\SettingType value. */
    type: string;
    choices: string[];
    /** The catalogue default is empty, so the field may be left empty. */
    nullable: boolean;
    /** Write-only: `value` is always null, `filled` says whether one is stored. */
    secret: boolean;
    /** `env`: an environment variable sets it now; `server`: only the server can ever set it. */
    locked: 'env' | 'server' | null;
    env: string | null;
    /** Form value (lists as "30, 14, 7", JSON as text); null for secrets and server-only keys. */
    value: string | boolean | null;
    filled: boolean;
}

export interface PlatformSettingGroup {
    id: string;
    title: string;
    description: string | null;
    fields: PlatformSettingField[];
}

export interface PengaturanProps {
    groups: PlatformSettingGroup[];
}

/** Select value for "not filled" (Radix Select has no empty value). */
export const NONE = '__none';

/** Values of one group's form; the server checks each value by its type (SettingCaster). */
export const groupSchema = z.object({
    values: z.record(z.string(), z.union([z.string(), z.boolean()])),
    clear: z.record(z.string(), z.boolean()),
});

export type GroupValues = z.input<typeof groupSchema>;

export function editableFields(group: PlatformSettingGroup): PlatformSettingField[] {
    return group.fields.filter((field) => field.locked === null);
}

/** Starting values: current values, empty inputs for secrets (never prefilled). */
export function groupDefaults(group: PlatformSettingGroup): GroupValues {
    const values: Record<string, string | boolean> = {};
    const clear: Record<string, boolean> = {};

    for (const field of editableFields(group)) {
        if (field.secret) {
            values[field.name] = '';
            clear[field.name] = false;
        } else if (field.type === 'boolean') {
            values[field.name] = field.value === true;
        } else if (field.type === 'choice' && field.nullable && (field.value ?? '') === '') {
            values[field.name] = NONE;
        } else {
            values[field.name] = typeof field.value === 'string' ? field.value : '';
        }
    }

    return { values, clear };
}

/**
 * What the server gets: every editable value ("not filled" as ''), a secret only when typed and not cleared, and
 * `clear` with the secrets to remove.
 */
export function groupPayload(group: PlatformSettingGroup) {
    return (input: z.output<typeof groupSchema>): Record<string, unknown> => {
        const values: Record<string, string | boolean> = {};
        const clear: Record<string, boolean> = {};

        for (const field of editableFields(group)) {
            const value = input.values[field.name];

            if (field.secret) {
                if (input.clear[field.name] === true) {
                    clear[field.name] = true;
                } else if (typeof value === 'string' && value.trim() !== '') {
                    values[field.name] = value;
                }
                continue;
            }

            if (value !== undefined) {
                values[field.name] = value === NONE ? '' : value;
            }
        }

        return { values, clear };
    };
}
