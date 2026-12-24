import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { z } from 'zod';

import { PageLayout, SpmbForm, useSpmbForm } from '@/components/spmb';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { halaman } from '@/routes/situs-admin';
import type { SharedProps } from '@/types';
import { hasErrors, SaveBar, SettingsSection, TranslationFields } from '@modules/Pengaturan/components';

import { OpenSiteButton } from './components/OpenSiteButton';
import { RestOfPage } from './components/RestOfPage';
import type { HalamanProps } from './components/tampilan';

const schema = z.looseObject({});

/**
 * "Persyaratan dan jadwal" (`situs.kelola`, D-264): the opening sentence of both public pages. The rest of the pages
 * follows the admission settings, so this page says where to change it.
 */
export default function Halaman() {
    const { values, requirements, schedule } = usePage<SharedProps & HalamanProps>().props;
    const t = useT();
    const form = useSpmbForm({ schema, defaultValues: values });
    const errors = form.formState.errors as Record<string, unknown>;
    const pages = [
        {
            id: 'pembuka-persyaratan',
            name: 'requirements_intro',
            icon: 'file-verified',
            title: t('SitusTampilan.halaman.requirementsTitle'),
            open: t('SitusTampilan.halaman.openRequirements'),
            rest: t('SitusTampilan.halaman.requirementsRest'),
            page: requirements,
        },
        {
            id: 'pembuka-jadwal',
            name: 'schedule_intro',
            icon: 'calendar-03',
            title: t('SitusTampilan.halaman.scheduleTitle'),
            open: t('SitusTampilan.halaman.openSchedule'),
            rest: t('SitusTampilan.halaman.scheduleRest'),
            page: schedule,
        },
    ] as const;

    return (
        <PageLayout
            sections={pages.map(({ id, title, name }) => ({ id, label: title, error: hasErrors(errors, [name]) }))}
        >
            <SpmbForm form={form} action={halaman.url()} method="put" className="flex flex-col gap-6">
                {pages.map(({ id, name, icon, title, open, rest, page }) => (
                    <SettingsSection key={id} id={id} title={title} icon={icon} fields={[name]}>
                        <div className="grid gap-6">
                            <TranslationFields
                                name={name}
                                label={t('SitusTampilan.halaman.introLabel')}
                                description={t('SitusTampilan.halaman.introHelp', { text: page.standard })}
                                multiline
                            />
                            <RestOfPage text={rest} links={page.links} />
                            <div>
                                <OpenSiteButton href={page.publicUrl} label={open} />
                            </div>
                        </div>
                    </SettingsSection>
                ))}

                <SaveBar label={t('SitusTampilan.halaman.save')} />
            </SpmbForm>
        </PageLayout>
    );
}

Halaman.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
