import { useState } from 'react';
import { useFormContext, useFormState } from 'react-hook-form';

import { FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const localeLabel: Record<string, string> = { en: 'App.translationEnglish', ar: 'App.translationArabic' };

export interface TranslatedField {
    name: string;
    label: string;
    multiline?: boolean;
    rows?: number;
    description?: string;
}

/**
 * "Terjemahan (tidak wajib)": the English and Arabic versions of a form's texts (D-109), one field per
 * language that is switched on, folded until something is filled in or has an error. Nothing shows while
 * both languages are off. Field names are "<name>_<locale>"; empty means the website shows the Indonesian text.
 */
export function TranslationFields({ fields, locales }: { fields: TranslatedField[]; locales: string[] }) {
    const t = useT();
    const { control, getValues } = useFormContext();
    const { errors } = useFormState({ control });
    const names = locales.flatMap((locale) => fields.map((field) => `${field.name}_${locale}`));
    const [open, setOpen] = useState(() => names.some((name) => String(getValues(name) ?? '').trim() !== ''));
    const hasError = names.some((name) => name in errors);

    if (locales.length === 0) {
        return null;
    }

    return (
        <details
            open={open || hasError}
            onToggle={(event) => setOpen(event.currentTarget.open)}
            className="group rounded-md border bg-muted/30"
        >
            <summary className="flex cursor-pointer list-none items-center gap-2 rounded-md px-4 py-3 text-sm font-medium outline-none hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50 [&::-webkit-details-marker]:hidden">
                <Icon name="language-square" className="size-4 text-muted-foreground" />
                <span>{t('App.translationTitle')}</span>
                <Icon
                    name="arrow-down-01-round"
                    className="ms-auto size-4 text-muted-foreground transition-transform group-open:rotate-180"
                />
            </summary>
            <div className="flex flex-col gap-4 border-t px-4 pt-3 pb-4">
                <p className="text-sm text-muted-foreground">{t('App.translationIntro')}</p>
                {fields.map((field) => (
                    <div key={field.name} className={cn('grid gap-4', !field.multiline && 'md:grid-cols-2')}>
                        {locales.map((locale) => (
                            <FormField
                                key={locale}
                                control={control}
                                name={`${field.name}_${locale}`}
                                render={({ field: input }) => (
                                    <FormItem>
                                        <FormLabel>{t(localeLabel[locale] ?? locale, [field.label])}</FormLabel>
                                        <FormControl>
                                            {field.multiline ? (
                                                <Textarea
                                                    {...input}
                                                    value={input.value ?? ''}
                                                    rows={field.rows ?? 3}
                                                    lang={locale}
                                                    dir={locale === 'ar' ? 'rtl' : 'ltr'}
                                                />
                                            ) : (
                                                <Input
                                                    {...input}
                                                    value={input.value ?? ''}
                                                    lang={locale}
                                                    dir={locale === 'ar' ? 'rtl' : 'ltr'}
                                                />
                                            )}
                                        </FormControl>
                                        {field.description && (
                                            <p className="text-sm text-muted-foreground">{field.description}</p>
                                        )}
                                        <FormMessage />
                                    </FormItem>
                                )}
                            />
                        ))}
                    </div>
                ))}
            </div>
        </details>
    );
}
