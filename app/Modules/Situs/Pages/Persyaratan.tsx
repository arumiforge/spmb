import { Head, usePage } from '@inertiajs/react';

import { EmptyState } from '@/components/spmb/EmptyState';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';

import { DocumentCard } from './situs/DocumentCard';
import { InfoHeader } from './situs/InfoHeader';
import { requirementSteps, splitDocuments } from './situs/logic';
import type { PersyaratanProps, RequirementDocument } from './situs/types';

function DocumentGroup({
    id,
    title,
    intro,
    documents,
}: {
    id: string;
    title: string;
    intro: string;
    documents: RequirementDocument[];
}) {
    return (
        <section aria-labelledby={id} className="flex flex-col gap-4" data-testid={id}>
            <div className="flex flex-col gap-1">
                <h2 id={id} className="text-xl font-bold tracking-tight sm:text-2xl">
                    {title}
                </h2>
                <p className="text-muted-foreground">{intro}</p>
            </div>
            <ul className="grid gap-4 md:grid-cols-2">
                {documents.map((doc) => (
                    <li key={doc.id}>
                        <DocumentCard doc={doc} />
                    </li>
                ))}
            </ul>
        </section>
    );
}

/**
 * /persyaratan (FR-WEB-01, overhaul stage 7, SSR): the uploads and the paper originals of the current year
 * (D-118), the registration steps and the next actions. An empty state while no document type is active (or
 * Berkas is off).
 */
export default function Persyaratan() {
    const { academicYear, documents, berkasOn, kartuOn, links } = usePage<PersyaratanProps>().props;
    const t = useT();
    const { uploads, paper } = splitDocuments(documents);
    const steps = requirementSteps({ hasDocuments: documents.length > 0, berkasOn, kartuOn });
    const title = t('SitusPublik.persyaratan.title');

    return (
        <PublicLayout>
            <Head title={title} />
            <div className="mx-auto flex max-w-5xl flex-col gap-10 px-4 py-8 sm:px-6 sm:py-12">
                <InfoHeader
                    home={links.home}
                    title={title}
                    academicYear={academicYear}
                    intro={t('SitusPublik.persyaratan.intro')}
                />

                {documents.length === 0 ? (
                    <EmptyState
                        icon="file-01"
                        title={t('SitusPublik.persyaratan.emptyTitle')}
                        description={t('SitusPublik.persyaratan.emptyText')}
                        className="rounded-xl border border-dashed"
                        data-testid="documents-empty"
                    />
                ) : (
                    <>
                        {uploads.length > 0 && (
                            <DocumentGroup
                                id="berkas-unggah"
                                title={t('SitusPublik.persyaratan.uploadsTitle')}
                                intro={t('SitusPublik.persyaratan.uploadsIntro')}
                                documents={uploads}
                            />
                        )}
                        {paper.length > 0 && (
                            <DocumentGroup
                                id="dokumen-asli"
                                title={t('SitusPublik.persyaratan.paperTitle')}
                                intro={t('SitusPublik.persyaratan.paperIntro')}
                                documents={paper}
                            />
                        )}
                    </>
                )}

                <section aria-labelledby="langkah" className="flex flex-col gap-4">
                    <h2 id="langkah" className="text-xl font-bold tracking-tight sm:text-2xl">
                        {t('SitusPublik.persyaratan.stepsTitle')}
                    </h2>
                    <ol className="flex flex-col gap-3" data-testid="requirement-steps">
                        {steps.map((key, i) => (
                            <li key={key} className="flex items-start gap-4 rounded-xl border bg-card p-4">
                                <span
                                    aria-hidden="true"
                                    className="grid size-9 shrink-0 place-items-center rounded-full bg-primary text-sm font-bold text-primary-foreground"
                                >
                                    {i + 1}
                                </span>
                                <p className="pt-1.5">{t(key)}</p>
                            </li>
                        ))}
                    </ol>
                </section>

                <div className="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    {links.register && (
                        <Button asChild size="lg" className="h-12 px-7 text-base">
                            <a href={links.register} data-testid="action-register">
                                <Icon name="user-add-01" className="size-5" />
                                {t('SitusPublik.common.register')}
                            </a>
                        </Button>
                    )}
                    {links.schedule && (
                        <Button
                            asChild
                            size="lg"
                            variant={links.register ? 'outline' : 'default'}
                            className="h-12 px-6 text-base"
                        >
                            <a href={links.schedule} data-testid="action-schedule">
                                <Icon name="calendar-03" className="size-5" />
                                {t('SitusPublik.common.seeSchedule')}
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
