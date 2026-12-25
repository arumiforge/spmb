import { usePage } from '@inertiajs/react';

import type { PublicPageProps } from '@/components/public/types';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';

import { ClassList } from './components/persyaratan/ClassList';
import { DocumentList } from './components/persyaratan/DocumentList';
import { FlowSteps } from './components/persyaratan/FlowSteps';
import { ReadyCard } from './components/persyaratan/ReadyCard';
import { StatementList } from './components/persyaratan/StatementList';

export type PersyaratanProps = {
    persyaratan: App.Modules.Situs.Data.PersyaratanData;
    links: { schedule: string | null; qna: string | null };
};

/**
 * Public page "Persyaratan" (D-235): open classes, documents to prepare, statements to agree to and the steps of the
 * school's flow, all from the school's settings, then a call to register. Each list has a friendly empty note.
 */
export default function Persyaratan({ persyaratan, links }: PersyaratanProps) {
    const t = useT();
    const { site } = usePage<PublicPageProps>().props;

    return (
        <PublicLayout>
            <header className="border-b bg-muted/40">
                <div className="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14">
                    <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">{t('SitusPersyaratan.title')}</h1>
                    <p
                        className="mt-3 max-w-2xl text-lg whitespace-pre-line text-muted-foreground"
                        data-testid="page-intro"
                    >
                        {persyaratan.intro ?? t('SitusPersyaratan.lead')}
                    </p>
                </div>
            </header>
            <div className="mx-auto max-w-7xl space-y-14 px-4 py-10 sm:px-6 sm:py-14">
                <ClassList classes={persyaratan.classes} />
                <DocumentList documents={persyaratan.documents} />
                <StatementList statements={persyaratan.statements} classes={persyaratan.classes} />
                <FlowSteps steps={persyaratan.steps} />
                <ReadyCard register={site?.register ?? null} links={links} />
            </div>
        </PublicLayout>
    );
}
