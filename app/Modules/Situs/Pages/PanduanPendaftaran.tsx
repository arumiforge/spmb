import { usePage } from '@inertiajs/react';

import type { PublicPageProps } from '@/components/public/types';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';

import { GuideAside } from './components/panduan/GuideAside';
import { GuideResultDay } from './components/panduan/GuideResultDay';
import { type GuideStep, GuideSteps } from './components/panduan/GuideSteps';

type Props = PublicPageProps<{ guide: App.Modules.Situs.Data.PanduanPendaftaranData }>;

/**
 * /panduan-pendaftaran (R10, D-235): how to register, step by step, in plain words. A step's button links to the
 * requirements, the schedule or the form only when that page exists (the server sends null otherwise).
 */
export default function PanduanPendaftaran() {
    const { guide } = usePage<Props>().props;
    const t = useT();
    const steps: GuideStep[] = [
        { key: 'requirements', icon: 'clipboard', url: guide.requirementsUrl },
        { key: 'documents', icon: 'file-01' },
        { key: 'schedule', icon: 'calendar-03', url: guide.scheduleUrl },
        { key: 'form', icon: 'note-edit', url: guide.registerUrl },
        { key: 'proof', icon: 'printer' },
        { key: 'test', icon: 'task-01' },
        { key: 'result', icon: 'megaphone-01' },
    ];

    return (
        <PublicLayout>
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-8 px-4 py-8 sm:px-6 sm:py-12">
                <header className="flex max-w-3xl flex-col gap-2">
                    <h1 className="text-3xl font-bold tracking-tight text-balance sm:text-4xl">
                        {t.or('SitusPanduan.title', 'Panduan pendaftaran')}
                    </h1>
                    <p className="text-lg text-muted-foreground">{t('SitusPanduan.intro')}</p>
                </header>
                <div className="grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
                    <div className="flex min-w-0 flex-col gap-10">
                        <section aria-labelledby="guide-steps-title" className="flex flex-col gap-4">
                            <h2 id="guide-steps-title" className="text-xl font-semibold tracking-tight">
                                {t('SitusPanduan.stepsTitle')}
                            </h2>
                            <GuideSteps steps={steps} />
                        </section>
                        {guide.resultStatusUrl && (
                            <GuideResultDay
                                statusUrl={guide.resultStatusUrl}
                                announcementsUrl={guide.announcementsUrl}
                            />
                        )}
                    </div>
                    <GuideAside requirementsUrl={guide.requirementsUrl} qnaUrl={guide.qnaUrl} />
                </div>
            </div>
        </PublicLayout>
    );
}
