import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import type { PublicPageProps } from '@/components/public/types';
import { EmptyState } from '@/components/spmb/EmptyState';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';

import { ScheduleActions } from './components/jadwal/ScheduleActions';
import type { JadwalProps } from './components/jadwal/types';
import { WaveCard } from './components/jadwal/WaveCard';

/**
 * /jadwal (D-235, SSR in id/en/ar): the current academic year and its waves with state, opening and closing time,
 * quota and the dated stages (registration, test, announcement, re-registration), all in the school's time zone.
 * An empty state while nothing is planned.
 */
export default function Jadwal() {
    const { academicYear, intro, waves, zone, links, locale } = usePage<PublicPageProps<JadwalProps>>().props;
    const t = useT();

    return (
        <div className="mx-auto flex max-w-7xl flex-col gap-8 px-4 py-8 sm:px-6 sm:py-12">
            <header className="flex max-w-3xl flex-col gap-3">
                {academicYear && (
                    <p className="text-sm font-semibold text-primary" data-testid="academic-year">
                        {t('SitusJadwal.year', { year: academicYear })}
                    </p>
                )}
                <h1 className="text-3xl font-bold tracking-tight text-balance sm:text-4xl">{t('SitusJadwal.title')}</h1>
                <p className="whitespace-pre-line text-muted-foreground sm:text-lg" data-testid="page-intro">
                    {intro ?? t('SitusJadwal.intro')}
                </p>
            </header>

            {waves.length === 0 ? (
                <EmptyState
                    icon="calendar-03"
                    title={t('SitusJadwal.empty.title')}
                    description={t('SitusJadwal.empty.text')}
                    className="rounded-xl border border-dashed"
                    data-testid="waves-empty"
                />
            ) : (
                <div className="flex flex-col gap-3">
                    <ol className="grid gap-4 lg:grid-cols-2">
                        {waves.map((wave) => (
                            <li key={wave.id}>
                                <WaveCard wave={wave} locale={locale} heading="h2" detailed />
                            </li>
                        ))}
                    </ol>
                    <p className="flex items-center gap-2 text-sm text-muted-foreground" data-testid="times-note">
                        <Icon name="time-04" className="size-4" />
                        {t('SitusJadwal.timesNote', { zone })}
                    </p>
                </div>
            )}

            <ScheduleActions links={links} />
        </div>
    );
}

Jadwal.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
