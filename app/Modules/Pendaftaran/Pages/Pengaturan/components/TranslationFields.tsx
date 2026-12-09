import type { FieldValues, Path } from 'react-hook-form';

import { InputField, TextareaField } from '@/components/spmb';
import { useT } from '@/lib/i18n';

export interface TranslatedField {
    /** Base column, e.g. "name": fields are "name_en", "name_ar". */
    name: string;
    label: string;
    multiline?: boolean;
}

/**
 * Optional English/Arabic versions of texts shown on the public website (D-109), only for the languages the
 * school switched on. Folded away by default: most schools leave them empty.
 */
export function TranslationFields<T extends FieldValues>({
    locales,
    fields,
}: {
    locales: string[];
    fields: TranslatedField[];
}) {
    const t = useT();

    if (locales.length === 0) {
        return null;
    }

    return (
        <details className="group rounded-md border px-4 py-3">
            <summary className="cursor-pointer text-sm font-medium">{t('Pendaftaran.translations')}</summary>
            <div className="mt-4 grid gap-4">
                <p className="text-sm text-muted-foreground">{t('App.translationIntro')}</p>
                {locales.map((locale) =>
                    fields.map((field) => {
                        const name = `${field.name}_${locale}` as Path<T>;
                        const label = t(locale === 'ar' ? 'App.translationArabic' : 'App.translationEnglish', [
                            field.label,
                        ]);

                        return field.multiline ? (
                            <TextareaField<T> key={name} name={name} label={label} rows={3} />
                        ) : (
                            <InputField<T> key={name} name={name} label={label} />
                        );
                    }),
                )}
            </div>
        </details>
    );
}
