import { Head, router, usePage } from '@inertiajs/react';
import { type ReactNode, useRef, useState } from 'react';
import { toast } from 'sonner';

import { Notice } from '@/components/admin/Notice';
import { StatusBadge } from '@/components/spmb/StatusBadge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';

import { Result } from './cek-status/Result';
import { Scores } from './cek-status/Scores';
import { areaTone, fileProblem, needsReplacing, sortDocuments } from './cek-status/logic';
import type { ApplicantDocument, CekStatusDataProps } from './cek-status/types';
import { postForm } from './daftar/http';
import { PublicCrumbs } from './daftar/PublicCrumbs';

function Section({ id, title, children }: { id: string; title: string; children: ReactNode }) {
    return (
        <section aria-labelledby={id} className="flex flex-col gap-4 rounded-xl border bg-card p-5 shadow-sm sm:p-6">
            <h2 id={id} className="text-lg font-semibold">
                {title}
            </h2>
            {children}
        </section>
    );
}

/** One document row; uploads the committee asked to replace get a file button. */
function DocumentRow({ document, uploadUrl }: { document: ApplicantDocument; uploadUrl: string }) {
    const t = useT();
    const input = useRef<HTMLInputElement>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const replace = needsReplacing(document);

    const send = async (file: File) => {
        const problem = fileProblem(file, document, t);
        if (problem) {
            setError(problem);
            return;
        }
        setError(null);
        setBusy(true);
        const body = new FormData();
        body.append('document_type_id', String(document.id));
        body.append('berkas', file);
        const result = await postForm<{ message: string }>(uploadUrl, body);
        setBusy(false);
        if (input.current) {
            input.current.value = '';
        }
        if (!result.ok) {
            setError(result.message ?? t('CekStatus.uploadFailed'));
            return;
        }
        toast.success(result.data.message || t('CekStatus.uploaded'));
        router.reload({ only: ['areas', 'documents'] });
    };

    return (
        <li className="flex flex-col gap-2 py-4 first:pt-0 last:pb-0" data-testid={`cek-status-doc-${document.id}`}>
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div className="flex min-w-0 flex-col gap-0.5">
                    <p className="font-medium">{document.name}</p>
                    <p className="text-sm text-muted-foreground">
                        {document.kind === 'paper'
                            ? document.due === 'reregistration'
                                ? t('CekStatus.dueReregistration')
                                : t('CekStatus.dueRegistration')
                            : t('CekStatus.kindUpload')}
                    </p>
                </div>
                {replace ? (
                    <StatusBadge
                        group="replace"
                        status={document.status}
                        label={t('CekStatus.needsReplacing')}
                        tone="warning"
                    />
                ) : (
                    <StatusBadge group="document" status={document.status} label={document.statusLabel} />
                )}
            </div>
            {document.note && <Notice tone="warning">{t('CekStatus.staffNote', [document.note])}</Notice>}
            {document.fileName && (
                <p className="text-sm text-muted-foreground">
                    <bdi>{t('CekStatus.currentFile', [document.fileName])}</bdi>
                </p>
            )}
            {document.receivedAt && (
                <p className="text-sm text-muted-foreground">{t('CekStatus.receivedOn', [document.receivedAt])}</p>
            )}
            {document.canUpload && (
                <div className="flex flex-col gap-2">
                    <input
                        ref={input}
                        type="file"
                        className="sr-only"
                        accept={document.accept.join(',')}
                        aria-label={document.name}
                        data-testid={`cek-status-file-${document.id}`}
                        onChange={(e) => {
                            const file = e.target.files?.[0];
                            if (file) {
                                void send(file);
                            }
                        }}
                    />
                    <div className="flex flex-wrap items-center gap-2">
                        <Button
                            type="button"
                            variant={replace ? 'default' : 'outline'}
                            disabled={busy}
                            onClick={() => input.current?.click()}
                        >
                            <Icon name={busy ? 'loading' : 'upload-04'} className={busy ? 'animate-spin' : undefined} />
                            {busy
                                ? t('CekStatus.uploading')
                                : document.fileName
                                  ? t('CekStatus.replace')
                                  : t('CekStatus.upload')}
                        </Button>
                        {document.template && (
                            <Button asChild variant="ghost" size="sm">
                                <a href={document.template.url}>
                                    <Icon name="download-04" />
                                    {document.template.label || t('CekStatus.template')}
                                </a>
                            </Button>
                        )}
                    </div>
                    <p className="text-xs text-muted-foreground">
                        {t('CekStatus.formats', [document.formats, document.maxLabel])}
                    </p>
                    {error && (
                        <p role="alert" className="text-sm text-destructive">
                            {error}
                        </p>
                    )}
                </div>
            )}
        </li>
    );
}

/**
 * /cek-status/data: the applicant's own page (D-008). Status per area (payment and equipment wait for stages 16
 * and 17), the admission result once it is announced (D-124), documents with re-upload when the committee asks, the test schedule or the "akan
 * diinformasikan" notice (D-121), the card and the address and contact parents may correct.
 */
export default function CekStatusData() {
    const { registration, areas, result, documents, test, card, contact, links } = usePage<CekStatusDataProps>().props;
    const t = useT();
    const facts: [string, string][] = [
        [t('CekStatus.facts.class'), registration.className],
        [t('CekStatus.facts.wave'), registration.waveName],
        [t('CekStatus.facts.academicYear'), registration.academicYear],
        [t('CekStatus.facts.registeredAt'), registration.registeredAtLabel],
        [t('CekStatus.facts.method'), registration.method],
    ];

    return (
        <PublicLayout>
            <Head title={t('CekStatus.dataTitle')} />
            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 py-8 sm:px-6 sm:py-12">
                <PublicCrumbs
                    items={[
                        { label: t('App.home'), url: links.home },
                        { label: t('CekStatus.crumb'), url: links.check },
                        { label: t('CekStatus.dataTitle') },
                    ]}
                />
                <header className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div className="flex flex-col gap-1">
                        <h1
                            className="text-2xl font-bold tracking-tight text-balance sm:text-3xl"
                            data-testid="cek-status-name"
                        >
                            {t('CekStatus.greeting', [registration.name])}
                        </h1>
                        <p className="text-muted-foreground">{t('CekStatus.lead')}</p>
                    </div>
                    <Button
                        type="button"
                        variant="outline"
                        className="self-start"
                        onClick={() => router.post(links.signOut)}
                        data-testid="cek-status-sign-out"
                    >
                        <Icon name="logout-01" />
                        {t('CekStatus.signOut')}
                    </Button>
                </header>

                <section className="flex flex-col gap-4 rounded-xl border bg-card p-5 shadow-sm sm:p-6">
                    <div className="flex flex-col gap-1">
                        <p className="text-sm text-muted-foreground">{t('CekStatus.facts.number')}</p>
                        <p
                            dir="ltr"
                            className="font-mono text-2xl font-bold tracking-wider break-all"
                            data-testid="cek-status-number-shown"
                        >
                            {registration.number}
                        </p>
                    </div>
                    <dl className="grid gap-3 border-t pt-4 text-sm sm:grid-cols-2">
                        {facts.map(([label, value]) => (
                            <div key={label}>
                                <dt className="text-muted-foreground">{label}</dt>
                                <dd className="font-medium">
                                    <bdi>{value || t('CekStatus.empty')}</bdi>
                                </dd>
                            </div>
                        ))}
                    </dl>
                </section>

                <Section id="cek-status-areas" title={t('CekStatus.areasTitle')}>
                    <ul className="grid gap-3 sm:grid-cols-2" data-testid="cek-status-areas">
                        {areas.map((area) => (
                            <li
                                key={area.key}
                                data-area={area.key}
                                className="flex flex-col gap-2 rounded-lg border p-4"
                            >
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <span className="font-medium">{t(`CekStatus.areas.${area.key}`)}</span>
                                    <StatusBadge
                                        group={area.group}
                                        status={area.status ?? 'later'}
                                        label={area.label}
                                        tone={areaTone(area)}
                                    />
                                </div>
                                {area.help && <p className="text-sm text-muted-foreground">{area.help}</p>}
                            </li>
                        ))}
                    </ul>
                </Section>

                {result && (
                    <Section id="cek-status-result" title={t('CekStatus.resultTitle')}>
                        <Result result={result} />
                    </Section>
                )}

                {card && (
                    <Section id="cek-status-card" title={t('CekStatus.cardTitle')}>
                        {card.state === 'available' && card.url ? (
                            <div className="flex flex-col gap-3">
                                <p className="text-sm text-muted-foreground">{t('CekStatus.cardText')}</p>
                                <Button asChild size="lg" className="self-start">
                                    <a href={card.url} data-testid="cek-status-card">
                                        <Icon name="download-04" />
                                        {t('CekStatus.cardDownload')}
                                    </a>
                                </Button>
                            </div>
                        ) : (
                            <Notice tone={card.state === 'cancelled' ? 'error' : 'info'}>
                                {card.state === 'cancelled' ? t('CekStatus.cardCancelled') : t('CekStatus.cardWaits')}
                            </Notice>
                        )}
                    </Section>
                )}

                {test && (
                    <Section id="cek-status-test" title={t('CekStatus.testTitle')}>
                        {test.schedule ? (
                            <div className="flex flex-col gap-3" data-testid="cek-status-test">
                                <dl className="grid gap-3 text-sm sm:grid-cols-2">
                                    <div>
                                        <dt className="text-muted-foreground">{t('CekStatus.testDay')}</dt>
                                        <dd className="font-medium">{test.schedule.day}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground">{t('CekStatus.testTime')}</dt>
                                        <dd className="font-medium">{test.schedule.time}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground">{t('CekStatus.testRoom')}</dt>
                                        <dd className="font-medium">
                                            <bdi>{test.schedule.room}</bdi>
                                        </dd>
                                    </div>
                                    {test.schedule.location && (
                                        <div>
                                            <dt className="text-muted-foreground">{t('CekStatus.testLocation')}</dt>
                                            <dd className="font-medium">
                                                <bdi>{test.schedule.location}</bdi>
                                            </dd>
                                        </div>
                                    )}
                                </dl>
                                <p className="text-sm text-muted-foreground">{t('CekStatus.testBring')}</p>
                            </div>
                        ) : (
                            <Notice tone="info">
                                <span data-testid="cek-status-test">
                                    {test.pending ? t('CekStatus.testPending') : t('CekStatus.testNone')}
                                </span>
                            </Notice>
                        )}
                        {test.scores && <Scores scores={test.scores} />}
                    </Section>
                )}

                {documents.length > 0 && (
                    <Section id="cek-status-documents" title={t('CekStatus.documentsTitle')}>
                        <p className="text-sm text-muted-foreground">{t('CekStatus.documentsIntro')}</p>
                        <ul className="flex flex-col divide-y">
                            {sortDocuments(documents).map((document) => (
                                <DocumentRow key={document.id} document={document} uploadUrl={links.upload} />
                            ))}
                        </ul>
                    </Section>
                )}

                {contact.length > 0 && (
                    <Section id="cek-status-contact" title={t('CekStatus.contactTitle')}>
                        <dl className="grid gap-3 text-sm sm:grid-cols-2">
                            {contact.map((item) => (
                                <div key={item.field}>
                                    <dt className="text-muted-foreground">{item.label}</dt>
                                    <dd className="font-medium break-words" data-field={item.field}>
                                        <bdi>{item.value || t('CekStatus.empty')}</bdi>
                                    </dd>
                                </div>
                            ))}
                        </dl>
                        <p className="text-sm text-muted-foreground">{t('CekStatus.contactNote')}</p>
                        {links.edit && (
                            <Button asChild variant="outline" className="self-start">
                                <a href={links.edit} data-testid="cek-status-edit">
                                    <Icon name="user-edit-01" />
                                    {t('CekStatus.edit')}
                                </a>
                            </Button>
                        )}
                    </Section>
                )}

                <p className="flex items-start gap-2 text-sm text-muted-foreground">
                    <Icon name="square-lock-02" className="mt-0.5 size-4 shrink-0" />
                    {t('CekStatus.signOutHelp')}
                </p>
            </div>
        </PublicLayout>
    );
}
