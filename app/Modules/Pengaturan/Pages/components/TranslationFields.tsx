import { useEffect, useRef, useState } from 'react';
import { useFormContext, useFormState } from 'react-hook-form';

import { InputField, TextareaField } from '@/components/spmb';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

export interface TranslationField {
    name: string;
    label: string;
    max: number;
    multiline?: boolean;
}

const labelKeys: Record<string, string> = { en: 'App.translationEnglish', ar: 'App.translationArabic' };

/**
 * Optional English and Arabic versions of texts the school types (D-109), under the Indonesian fields:
 * a fold "Terjemahan (tidak wajib)" with one field per language that is switched on (`<name>_<locale>`).
 * It opens by itself when something is filled in or has an error; nothing shows when both languages are off.
 */
export function TranslationFields({ fields, locales }: { fields: TranslationField[]; locales: string[] }) {
    const t = useT();
    const { getValues } = useFormContext();
    const { errors } = useFormState();

    const details = useRef<HTMLDetailsElement>(null);
    const names = fields.flatMap((field) => locales.map((locale) => `${field.name}_${locale}`));
    const hasError = names.some((name) => errors[name] !== undefined);
    // Open at first when something is filled in; afterwards the user decides, except that an error opens it.
    const [initiallyOpen] = useState(() => names.some((name) => String(getValues(name) ?? '').trim() !== ''));

    useEffect(() => {
        if (hasError && details.current) {
            details.current.open = true;
        }
    }, [hasError]);

    if (locales.length === 0) {
        return null;
    }

    return (
        <details ref={details} className="group rounded-md border bg-muted/30" open={initiallyOpen || undefined}>
            <summary className="flex cursor-pointer list-none items-center gap-2 rounded-md px-3 py-2.5 text-sm font-medium focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none [&::-webkit-details-marker]:hidden">
                <Icon name="language-square" className="size-4 text-muted-foreground" />
                <span>{t('App.translationTitle')}</span>
                <Icon
                    name="arrow-down-01-round"
                    className="ms-auto size-4 text-muted-foreground transition-transform group-open:rotate-180"
                />
            </summary>
            <div className="flex flex-col gap-4 border-t px-3 pt-3 pb-4">
                <p className="text-sm text-muted-foreground">{t('App.translationIntro')}</p>
                {fields.map((field) => (
                    <div
                        key={field.name}
                        className={field.multiline ? 'grid gap-4' : 'grid grid-cols-1 gap-4 md:grid-cols-2'}
                    >
                        {locales.map((locale) => {
                            const name = `${field.name}_${locale}`;
                            const label = t(labelKeys[locale] ?? 'App.translationEnglish', [field.label]);

                            return (
                                <div key={name} lang={locale} dir={locale === 'ar' ? 'rtl' : 'ltr'}>
                                    {field.multiline ? (
                                        <TextareaField name={name} label={label} rows={3} />
                                    ) : (
                                        <InputField name={name} label={label} />
                                    )}
                                </div>
                            );
                        })}
                    </div>
                ))}
            </div>
        </details>
    );
}
