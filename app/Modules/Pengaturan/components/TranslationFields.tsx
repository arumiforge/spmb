import type { ReactNode } from 'react';
import { useFormContext } from 'react-hook-form';

import { FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { LOCALES, type Locale } from './types';

export interface TranslationFieldsProps {
    /** Form field holding `{ id, en, ar }` (a `translated` setting). */
    name: string;
    label: ReactNode;
    description?: ReactNode;
    /** Languages to show; Indonesian always comes first and is the only required one. Default: all three. */
    locales?: readonly string[];
    /** Indonesian must be filled in. */
    required?: boolean;
    /** A text area instead of a one-line input. */
    multiline?: boolean;
    disabled?: boolean;
    className?: string;
}

/**
 * One text in several languages (D-109): an input per language, Arabic written right to left. Only Indonesian
 * can be required; the others are marked optional and an empty one falls back to Indonesian on the public pages.
 */
export function TranslationFields({
    name,
    label,
    description,
    locales = LOCALES,
    required,
    multiline,
    disabled,
    className,
}: TranslationFieldsProps) {
    const t = useT();
    const { control } = useFormContext();
    const shown = LOCALES.filter((locale) => locale === 'id' || locales.includes(locale));

    return (
        <fieldset className={cn('grid gap-3', className)}>
            <legend className="mb-1 text-sm font-medium">{label}</legend>
            {description && <p className="-mt-1 text-sm text-muted-foreground">{description}</p>}
            <div className={cn('grid gap-3', shown.length > 1 && !multiline && 'lg:grid-cols-2')}>
                {shown.map((locale: Locale) => (
                    <FormField
                        key={locale}
                        control={control}
                        name={`${name}.${locale}`}
                        render={({ field }) => (
                            <FormItem>
                                <FormLabel className="text-muted-foreground">
                                    <span>{t(`Pengaturan.translation.${locale}`)}</span>
                                    {locale === 'id' && required ? (
                                        <span aria-hidden="true" className="text-destructive">
                                            *
                                        </span>
                                    ) : (
                                        locale !== 'id' && (
                                            <span className="font-normal">({t('Pengaturan.translation.optional')})</span>
                                        )
                                    )}
                                </FormLabel>
                                <FormControl>
                                    {multiline ? (
                                        <Textarea
                                            {...field}
                                            value={field.value ?? ''}
                                            lang={locale}
                                            dir={locale === 'ar' ? 'rtl' : 'ltr'}
                                            disabled={disabled}
                                            rows={3}
                                        />
                                    ) : (
                                        <Input
                                            {...field}
                                            value={field.value ?? ''}
                                            lang={locale}
                                            dir={locale === 'ar' ? 'rtl' : 'ltr'}
                                            disabled={disabled}
                                            aria-required={(locale === 'id' && required) || undefined}
                                        />
                                    )}
                                </FormControl>
                                <FormMessage />
                            </FormItem>
                        )}
                    />
                ))}
            </div>
            {/* Errors for the whole value (e.g. "Indonesian is required" from the server). */}
            <FormField
                control={control}
                name={name}
                render={() => (
                    <FormItem className="empty:hidden">
                        <FormMessage />
                    </FormItem>
                )}
            />
        </fieldset>
    );
}
