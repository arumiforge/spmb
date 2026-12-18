import { useFormContext, useFormState } from 'react-hook-form';

import { SettingsSection as KitSettingsSection, type FoldingCardProps } from '@/components/spmb';

export interface SettingsSectionProps extends FoldingCardProps {
    /**
     * Form fields inside this section: the card is marked (and opens) when one of them has an error. Needs an
     * enclosing SpmbForm; leave it out for a section without form fields and pass `error` yourself.
     */
    fields?: string[];
}

/**
 * A settings group (D-100) on a Pengaturan page: the kit's folding SettingsSection, which also notices errors
 * of its own fields. Give every section a stable `id`; the page's PageLayout `sections` list links to it.
 */
export function SettingsSection({ fields, error, ...props }: SettingsSectionProps) {
    return fields ? (
        <WatchedSection fields={fields} {...props} />
    ) : (
        <KitSettingsSection error={error} {...props} />
    );
}

function WatchedSection({ fields, ...props }: FoldingCardProps & { fields: string[] }) {
    const { control } = useFormContext();
    const { errors } = useFormState({ control, name: fields });
    const error = fields.some((name) => name.split('.').reduce<unknown>(
        (node, part) => (node && typeof node === 'object' ? (node as Record<string, unknown>)[part] : undefined),
        errors,
    ) !== undefined);

    return <KitSettingsSection error={error} {...props} />;
}

/** Whether any of `fields` has an error in `errors` (server errors by flat name included); for PageLayout sections. */
export function hasErrors(errors: Record<string, unknown>, fields: string[]): boolean {
    return fields.some((name) => Object.keys(errors).some((key) => key === name || key.startsWith(`${name}.`)));
}
