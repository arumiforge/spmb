import { Head, usePage } from '@inertiajs/react';

import { EmptyState } from '@/components/spmb/EmptyState';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';

import { InfoHeader } from './situs/InfoHeader';
import { RegistrationNotice } from './situs/RegistrationNotice';
import type { JadwalProps } from './situs/types';
import { WaveCard } from './situs/WaveCard';

/**
 * /jadwal (FR-WEB-02, overhaul stage 7, SSR): the registration state and the waves of the current year with
 * status, opening and closing times, quota, test, announcement and re-registration dates (D-121). An empty
 * state while no wave is planned.
 */
export default function Jadwal() {
    const { academicYear, waves, banner, links } = usePage<JadwalProps>().props;
    const t = useT();
    const title = t('SitusPublik.jadwal.title');

    return (
        <PublicLayout>
            <Head title={title} />
            <div className="mx-auto flex max-w-7xl flex-col gap-8 px-4 py-8 sm:px-6 sm:py-12">
                <InfoHeader
                    home={links.home}
                    title={title}
                    academicYear={academicYear}
                    intro={t('SitusPublik.jadwal.intro')}
                />

                {waves.length === 0 ? (
                    <EmptyState
                        icon="calendar-03"
                        title={t('SitusPublik.waves.emptyTitle')}
                        description={t('SitusPublik.waves.emptyText')}
                        className="rounded-xl border border-dashed"
                        data-testid="waves-empty"
                    />
                ) : (
                    <>
                        {banner && (
                            <RegistrationNotice
                                banner={banner}
                                action={
                                    banner.state === 'open' &&
                                    links.register && (
                                        <Button asChild size="lg" className="w-full sm:w-auto">
                                            <a href={links.register} data-testid="banner-register">
                                                <Icon name="user-add-01" className="size-5" />
                                                {t('SitusPublik.common.register')}
                                            </a>
                                        </Button>
                                    )
                                }
                            />
                        )}
                        <div className="flex flex-col gap-3">
                            <ol className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                                {waves.map((wave) => (
                                    <li key={wave.id}>
                                        <WaveCard wave={wave} heading="h2" detailed />
                                    </li>
                                ))}
                            </ol>
                            <p className="flex items-center gap-2 text-sm text-muted-foreground">
                                <Icon name="time-04" className="size-4" />
                                {t('SitusPublik.jadwal.timesNote')}
                            </p>
                        </div>
                    </>
                )}

                <div className="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    {links.requirements && (
                        <Button asChild size="lg" variant="outline" className="h-12 px-6 text-base">
                            <a href={links.requirements} data-testid="action-requirements">
                                <Icon name="clipboard" className="size-5" />
                                {t('SitusPublik.common.seeRequirements')}
                            </a>
                        </Button>
                    )}
                    {links.checkStatus && (
                        <Button asChild size="lg" variant="outline" className="h-12 px-6 text-base">
                            <a href={links.checkStatus} data-testid="action-check-status">
                                <Icon name="search" className="size-5" />
                                {t('SitusPublik.common.checkStatus')}
                            </a>
                        </Button>
                    )}
                </div>
            </div>
        </PublicLayout>
    );
}
