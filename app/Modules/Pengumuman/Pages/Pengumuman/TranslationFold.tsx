import { useFormContext } from 'react-hook-form';

import { FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useT } from '@/lib/i18n';

import type { AnnouncementFormValues } from './form-schema';
import type { LocaleCode } from './types';

/**
 * Optional title and body in the school's other languages (D-109). Folded away, as most announcements stay
 * Indonesian; open when a translation is filled in or has a mistake. The Arabic fields run right to left.
 */
export function TranslationFold({ locales, open }: { locales: LocaleCode[]; open: boolean }) {
    const t = useT();
    const { control, formState } = useFormContext<AnnouncementFormValues>();
    const { title, body } = formState.errors;
    const mistake = locales.some((locale) => title?.[locale] || body?.[locale]);

    if (locales.length === 0) return null;

    return (
        <details
            className="group rounded-md border px-4 py-3"
            open={open || mistake || undefined}
            data-testid="terjemahan"
        >
            <summary className="min-h-11 cursor-pointer py-2 text-sm font-medium">
                {t('Pengumuman.form.translations')}
            </summary>
            <div className="mt-2 grid gap-6">
                <p className="text-sm text-muted-foreground">{t('Pengumuman.form.translationIntro')}</p>
                {locales.map((locale) => {
                    const language = t(`Pengumuman.languages.${locale}`);
                    const text = { lang: locale, dir: locale === 'ar' ? 'rtl' : 'ltr' };

                    return (
                        <div key={locale} className="grid gap-4">
                            <FormField
                                control={control}
                                name={`title.${locale}`}
                                render={({ field }) => (
                                    <FormItem>
                                        <FormLabel>{t('Pengumuman.form.translationTitle', { language })}</FormLabel>
                                        <FormControl>
                                            <Input {...text} {...field} value={field.value ?? ''} />
                                        </FormControl>
                                        <FormMessage />
                                    </FormItem>
                                )}
                            />
                            <FormField
                                control={control}
                                name={`body.${locale}`}
                                render={({ field }) => (
                                    <FormItem>
                                        <FormLabel>{t('Pengumuman.form.translationBody', { language })}</FormLabel>
                                        <FormControl>
                                            <Textarea {...text} {...field} rows={6} value={field.value ?? ''} />
                                        </FormControl>
                                        <FormMessage />
                                    </FormItem>
                                )}
                            />
                        </div>
                    );
                })}
            </div>
        </details>
    );
}
