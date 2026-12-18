import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useFormContext } from 'react-hook-form';
import { z } from 'zod';

import { PageLayout, SpmbForm, useSpmbForm } from '@/components/spmb';
import { Checkbox } from '@/components/ui/checkbox';
import { FormControl, FormField, FormItem, FormMessage } from '@/components/ui/form';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { SharedProps } from '@/types';

import { fieldOf, hasErrors, SaveBar, SettingField, SettingsSection } from '../components';
import type { BahasaWaktuProps, LanguageOption } from './types';

const FORM_ID = 'pengaturan-bahasa-waktu';
const schema = z.object({ languages: z.array(z.string()), timezone: z.string() });

/**
 * "Bahasa dan waktu" (`pengaturan.sekolah`, D-224): languages of the public pages (Indonesian always on, the
 * others only when the plan includes them) and the school's time zone.
 */
export default function BahasaWaktu() {
    const { fields, values, languages, action } = usePage<SharedProps & BahasaWaktuProps>().props;
    const t = useT();
    const form = useSpmbForm({ schema, defaultValues: values });
    const errors = form.formState.errors as Record<string, unknown>;

    return (
        <PageLayout
            sections={[
                {
                    id: 'bagian-bahasa',
                    label: t('PengaturanSekolah.locale.sections.languages'),
                    error: hasErrors(errors, ['languages']),
                },
                {
                    id: 'bagian-zona',
                    label: t('PengaturanSekolah.locale.sections.timezone'),
                    error: hasErrors(errors, ['timezone']),
                },
            ]}
        >
            <SpmbForm id={FORM_ID} form={form} action={action} method="put" className="flex flex-col gap-6">
                <SettingsSection
                    id="bagian-bahasa"
                    title={t('PengaturanSekolah.locale.sections.languages')}
                    intro={t('PengaturanSekolah.locale.sections.languagesHelp')}
                    icon="language-square"
                    fields={['languages']}
                >
                    <LanguageChecklist options={languages} />
                </SettingsSection>

                <SettingsSection
                    id="bagian-zona"
                    title={t('PengaturanSekolah.locale.sections.timezone')}
                    intro={t('PengaturanSekolah.locale.sections.timezoneHelp')}
                    icon="time-04"
                    fields={['timezone']}
                >
                    <SettingField field={fieldOf(fields, 'timezone')} className="max-w-sm" />
                </SettingsSection>

                <SaveBar />
            </SpmbForm>
        </PageLayout>
    );
}

/** The language checkboxes: Indonesian locked on, languages outside the plan shown but not selectable. */
function LanguageChecklist({ options }: { options: LanguageOption[] }) {
    const t = useT();
    const { control } = useFormContext<{ languages: string[] }>();

    return (
        <FormField
            control={control}
            name="languages"
            render={({ field }) => {
                const value = Array.isArray(field.value) ? field.value : [];
                const toggle = (code: string, checked: boolean) => {
                    const next = new Set(value);
                    if (checked) {
                        next.add(code);
                    } else {
                        next.delete(code);
                    }
                    field.onChange(options.map((option) => option.value).filter((option) => next.has(option)));
                };

                return (
                    <FormItem>
                        <FormControl>
                            <div
                                ref={field.ref}
                                tabIndex={-1}
                                role="group"
                                aria-label={t('PengaturanSekolah.locale.sections.languages')}
                                className="grid gap-3 outline-none sm:grid-cols-3"
                            >
                                {options.map((option) => {
                                    const id = `bahasa-${option.value}`;
                                    const off = option.locked || !option.allowed;

                                    return (
                                        <div
                                            key={option.value}
                                            className={cn(
                                                'flex items-start gap-3 rounded-lg border p-3',
                                                off && 'bg-muted/40',
                                            )}
                                        >
                                            <Checkbox
                                                id={id}
                                                checked={
                                                    option.locked || (option.allowed && value.includes(option.value))
                                                }
                                                onCheckedChange={(checked) => toggle(option.value, checked === true)}
                                                onBlur={field.onBlur}
                                                disabled={off}
                                                className="mt-0.5"
                                            />
                                            <label htmlFor={id} className="grid gap-0.5 text-sm leading-snug">
                                                <span className="font-medium">{option.label}</span>
                                                {option.locked && (
                                                    <span className="text-muted-foreground">
                                                        {t('PengaturanSekolah.locale.locked')}
                                                    </span>
                                                )}
                                                {!option.allowed && (
                                                    <span className="text-muted-foreground">
                                                        {t('PengaturanSekolah.locale.notInPlan')}
                                                    </span>
                                                )}
                                            </label>
                                        </div>
                                    );
                                })}
                            </div>
                        </FormControl>
                        <FormMessage />
                    </FormItem>
                );
            }}
        />
    );
}

BahasaWaktu.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
