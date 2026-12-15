import { InputField, TextareaField } from '@/components/spmb';
import { useT } from '@/lib/i18n';

import type { AnnouncementFormValues } from './types';

/**
 * Optional English and Arabic title and body (D-109), only for the languages the school switched on. Folded away
 * by default (most announcements stay Indonesian); open when a translation is filled in.
 */
export function TranslationFold({ locales, open }: { locales: ('en' | 'ar')[]; open: boolean }) {
    const t = useT();

    if (locales.length === 0) {
        return null;
    }

    return (
        <details className="group rounded-md border px-4 py-3" open={open || undefined} data-testid="translations">
            <summary className="cursor-pointer text-sm font-medium">{t('Pengumuman.translations')}</summary>
            <div className="mt-4 grid gap-6">
                <p className="text-sm text-muted-foreground">{t('Pengumuman.translationIntro')}</p>
                {locales.map((locale) => {
                    const language = t(`Pengumuman.languageNames.${locale}`);

                    return (
                        <fieldset key={locale} className="grid gap-4" dir={locale === 'ar' ? 'rtl' : undefined}>
                            <legend className="mb-1 font-medium">{language}</legend>
                            <InputField<AnnouncementFormValues>
                                name={`title_${locale}`}
                                label={t('Pengumuman.translationTitle', [language])}
                            />
                            <TextareaField<AnnouncementFormValues>
                                name={`body_${locale}`}
                                label={t('Pengumuman.translationBody', [language])}
                                rows={6}
                            />
                        </fieldset>
                    );
                })}
            </div>
        </details>
    );
}
