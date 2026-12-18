import type { ReactNode } from 'react';

import { CheckboxGroupField, InputField, SelectField, SwitchField, TextareaField } from '@/components/spmb';
import { useT } from '@/lib/i18n';

import { ColorField } from './ColorField';
import { SecretField } from './SecretField';
import { TranslationFields } from './TranslationFields';
import type { SettingFieldMeta } from './types';

export interface SettingFieldProps {
    /** The setting as the controller describes it (SettingsForm::fields()). */
    field: SettingFieldMeta;
    /** Help under the field. */
    description?: ReactNode;
    /** Overrides the catalogue label. */
    label?: ReactNode;
    required?: boolean;
    /** Languages for a `translated` setting (default all three). */
    locales?: readonly string[];
    className?: string;
}

const INPUT_TYPES: Partial<Record<SettingFieldMeta['type'], string>> = {
    email: 'email',
    url: 'url',
    phone: 'tel',
    integer: 'number',
    date: 'date',
    time: 'time',
    datetime: 'datetime-local',
};

/**
 * Renders one catalogue setting with the right control for its type: switch (boolean), select (choice),
 * checkboxes (list with choices), colour, secret, translations, text area (text) or an input. A setting set on
 * the server (`readOnly`) is shown disabled with a note. Rules stay on the server (SettingCaster).
 */
export function SettingField({ field, description, label, required, locales, className }: SettingFieldProps) {
    const t = useT();
    const shownLabel = label ?? field.label;
    const disabled = field.readOnly;
    const help = disabled ? (
        <>
            {description ? <>{description} </> : null}
            {t('Pengaturan.readOnly')}
        </>
    ) : (
        description
    );
    const common = { name: field.name, label: shownLabel, description: help, disabled, required, className };

    switch (field.type) {
        case 'boolean':
            return <SwitchField {...common} />;
        case 'choice':
            return <SelectField {...common} options={field.choices} />;
        case 'list':
            return field.choices.length > 0 ? (
                <CheckboxGroupField {...common} options={field.choices} />
            ) : (
                <InputField {...common} />
            );
        case 'color':
            return <ColorField {...common} />;
        case 'secret':
            return <SecretField {...common} filled={field.filled} />;
        case 'translated':
            return <TranslationFields {...common} locales={locales} />;
        case 'text':
            return <TextareaField {...common} rows={3} />;
        default:
            return (
                <InputField
                    {...common}
                    type={INPUT_TYPES[field.type] ?? 'text'}
                    inputMode={field.type === 'integer' ? 'numeric' : undefined}
                />
            );
    }
}

/** Finds a field description by form name; throws when the controller did not send it (a programming error). */
export function fieldOf(fields: SettingFieldMeta[], name: string): SettingFieldMeta {
    const found = fields.find((field) => field.name === name);
    if (!found) {
        throw new Error(`Setting field "${name}" is missing from the page props.`);
    }

    return found;
}
