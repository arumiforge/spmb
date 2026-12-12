import { InputField, RadioGroupField, SelectField, TextareaField } from '@/components/spmb/form';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { useChoiceOptions } from './hooks';
import { maybeText } from './text';
import type { FieldMode } from './types';

const NUMERIC = new Set([
    'nik',
    'kk_number',
    'nisn',
    'father_nik',
    'mother_nik',
    'guardian_nik',
    'rt',
    'rw',
    'postal_code',
    'child_order',
    'siblings_count',
    'graduation_year',
]);
const PHONES = new Set(['phone', 'father_phone', 'mother_phone', 'guardian_phone', 'contact_phone', 'alt_phone']);
const SHORT = new Set(['rt', 'rw', 'postal_code', 'child_order', 'siblings_count', 'graduation_year']);
const WIDE = new Set(['full_name', 'address', 'achievements', 'gender', 'contact_phone_owner']);

const AUTOCOMPLETE: Record<string, string> = {
    full_name: 'name',
    birth_date: 'bday',
    address: 'street-address',
    postal_code: 'postal-code',
    contact_email: 'email',
    contact_phone: 'tel',
};

/**
 * One FormFields key as the right kit control (radio, select, textarea, date or text input). `hint` adds a
 * sentence after the field's help (the staff form marks staff-only fields with it).
 */
export function FieldControl({
    name,
    mode,
    className,
    hint,
}: {
    name: string;
    mode: FieldMode;
    className?: string;
    hint?: string;
}) {
    const t = useT();
    const options = useChoiceOptions();
    const label = t(`Daftar.fields.${name}`);
    const description = [maybeText(t, `Daftar.help.${name}`), hint].filter(Boolean).join(' ') || undefined;
    const placeholder = maybeText(t, `Daftar.placeholders.${name}`);
    const required = mode === 'required';
    const span = cn(WIDE.has(name) && 'sm:col-span-2', className);

    if (name === 'gender' || name === 'contact_phone_owner') {
        return (
            <RadioGroupField
                name={name}
                label={label}
                description={description}
                required={required}
                options={options(name)}
                orientation="row"
                className={span}
            />
        );
    }
    if (name === 'religion') {
        return (
            <SelectField
                name={name}
                label={label}
                description={description}
                required={required}
                options={options(name)}
                placeholder={placeholder}
                className={span}
            />
        );
    }
    if (name === 'achievements') {
        return (
            <TextareaField
                name={name}
                label={label}
                description={description}
                required={required}
                placeholder={placeholder}
                rows={3}
                className={span}
            />
        );
    }

    let type = 'text';
    let inputMode: 'numeric' | 'tel' | 'email' | undefined;
    if (name === 'birth_date') {
        type = 'date';
    } else if (name === 'contact_email') {
        type = 'email';
        inputMode = 'email';
    } else if (PHONES.has(name)) {
        type = 'tel';
        inputMode = 'tel';
    } else if (NUMERIC.has(name)) {
        inputMode = 'numeric';
    }

    return (
        <InputField
            name={name}
            label={label}
            description={description}
            required={required}
            type={type}
            inputMode={inputMode}
            placeholder={placeholder}
            autoComplete={AUTOCOMPLETE[name] ?? 'off'}
            className={cn(SHORT.has(name) && 'sm:max-w-48', span)}
        />
    );
}
