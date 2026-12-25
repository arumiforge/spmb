import { Link, router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT, type TFunction } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { bodyClass } from './body';
import { StateBadge } from './StateBadge';
import { StepDialog } from './StepDialog';
import type { AnnouncementDetail, AnnouncementStep, AnnouncementVersion, DetailProps } from './types';

/**
 * One announcement (pengumuman.kelola): the text as the website shows it, its state, the results in it and what
 * happened to it. Approvers (pengumuman.setujui) also approve, publish and take it back; only a draft is deleted.
 */
export default function Detail() {
    const { announcement, approveAt, timezone, limits, abilities, actions, errors } = usePage<
        SharedProps & DetailProps
    >().props;
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [busy, setBusy] = useState(false);
    const [step, setStep] = useState<'approve' | 'return' | null>(null);
    const { title, results } = announcement;

    const post = (url: string, data: Record<string, string> = {}) =>
        router.post(url, data, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setBusy(true),
            onSuccess: () => setStep(null),
            onFinish: () => setBusy(false),
        });

    const publishNow = async (url: string) => {
        const ok = await confirm({
            title: t('Pengumuman.dialog.publishTitle', { title }),
            description: [t('Pengumuman.dialog.publishText'), publishResults(results, t)].filter(Boolean).join(' '),
            confirmLabel: t('Pengumuman.dialog.publishConfirm'),
        });
        if (ok) post(url);
    };

    const remove = async (url: string) => {
        const ok = await confirm({
            title: t('Pengumuman.dialog.deleteTitle', { title }),
            description: [
                t('Pengumuman.dialog.deleteText'),
                results && results.total > 0 ? t('Pengumuman.dialog.deleteResults') : '',
            ]
                .filter(Boolean)
                .join(' '),
            confirmLabel: t('Pengumuman.dialog.deleteConfirm'),
            tone: 'destructive',
        });
        if (ok) post(url);
    };

    return (
        <div className="flex min-w-0 flex-col gap-6">
            <div
                className="grid gap-2 *:h-11 sm:flex sm:flex-wrap sm:items-center sm:*:h-9"
                data-testid="aksi-pengumuman"
            >
                {actions.approve && (
                    <Button type="button" onClick={() => setStep('approve')} disabled={busy}>
                        <Icon name="checkmark-badge-01" aria-hidden />
                        {t('Pengumuman.detail.approve')}
                    </Button>
                )}
                {actions.publish && (
                    <Button
                        type="button"
                        variant={actions.approve ? 'outline' : 'default'}
                        onClick={() => void publishNow(actions.publish!)}
                        disabled={busy}
                    >
                        <Icon name="megaphone-01" aria-hidden />
                        {t('Pengumuman.detail.publishNow')}
                    </Button>
                )}
                <Button asChild variant="outline">
                    <Link href={actions.edit}>
                        <Icon name="edit-02" aria-hidden />
                        {t('Pengumuman.detail.edit')}
                    </Link>
                </Button>
                {actions.return && (
                    <Button type="button" variant="outline" onClick={() => setStep('return')} disabled={busy}>
                        <Icon name="link-backward" aria-hidden />
                        {t('Pengumuman.detail.return')}
                    </Button>
                )}
                {announcement.publicUrl && (
                    <Button asChild variant="outline">
                        <a href={announcement.publicUrl} target="_blank" rel="noopener">
                            <Icon name="global" aria-hidden />
                            {t('Pengumuman.detail.viewPublic')}
                        </a>
                    </Button>
                )}
                {actions.delete && (
                    <Button
                        type="button"
                        variant="ghost"
                        className="text-destructive"
                        onClick={() => void remove(actions.delete!)}
                        disabled={busy}
                    >
                        <Icon name="delete-02" aria-hidden />
                        {t('Pengumuman.detail.delete')}
                    </Button>
                )}
                <Button asChild variant="ghost">
                    <Link href={actions.back}>
                        <Icon name="arrow-left-01-round" aria-hidden />
                        {t('Pengumuman.detail.back')}
                    </Link>
                </Button>
            </div>

            <Notice tone={announcement.state === 'live' ? 'success' : 'info'}>
                <span data-testid="keadaan-pengumuman">{stateHint(announcement, abilities.approve, t)}</span>
            </Notice>

            <div className="grid min-w-0 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
                <Card className="min-w-0">
                    <CardHeader>
                        <CardTitle>{t('Pengumuman.preview.title')}</CardTitle>
                        <CardDescription>{t('Pengumuman.preview.intro')}</CardDescription>
                    </CardHeader>
                    <CardContent className="min-w-0">
                        <Versions versions={announcement.versions} />
                    </CardContent>
                </Card>

                <div className="flex min-w-0 flex-col gap-6">
                    {results && <Results results={results} url={actions.results} />}
                    <Info announcement={announcement} />
                    <Steps steps={announcement.steps} />
                </div>
            </div>

            {step === 'approve' && actions.approve && (
                <StepDialog
                    field="time"
                    title={t('Pengumuman.dialog.approveTitle', { title })}
                    description={[
                        t('Pengumuman.dialog.approveText'),
                        results && results.ready > 0
                            ? t('Pengumuman.dialog.approveResults', { count: results.ready })
                            : '',
                    ]
                        .filter(Boolean)
                        .join(' ')}
                    label={t('Pengumuman.dialog.approveField')}
                    help={t('Pengumuman.dialog.approveHelp', { zone: timezone })}
                    initial={approveAt}
                    invalid={t('Pengumuman.errors.publishAt')}
                    submitLabel={t('Pengumuman.dialog.approveConfirm')}
                    submitIcon="checkmark-badge-01"
                    error={errors.publish_at}
                    busy={busy}
                    onSubmit={(publishAt) => post(actions.approve!, { publish_at: publishAt })}
                    onClose={() => setStep(null)}
                />
            )}
            {step === 'return' && actions.return && (
                <StepDialog
                    field="reason"
                    title={t('Pengumuman.dialog.returnTitle', { title })}
                    description={[
                        t('Pengumuman.dialog.returnText'),
                        results && results.total > 0 ? t('Pengumuman.dialog.returnResults') : '',
                    ]
                        .filter(Boolean)
                        .join(' ')}
                    label={t('Pengumuman.dialog.reason')}
                    help={t('Pengumuman.dialog.reasonHelp')}
                    min={limits.reasonMin}
                    max={limits.reasonMax}
                    invalid={t('Pengumuman.dialog.reasonLength', { min: limits.reasonMin, max: limits.reasonMax })}
                    submitLabel={t('Pengumuman.dialog.returnConfirm')}
                    submitIcon="link-backward"
                    error={errors.reason}
                    busy={busy}
                    onSubmit={(reason) => post(actions.return!, { reason })}
                    onClose={() => setStep(null)}
                />
            )}
            {dialog}
        </div>
    );
}

/** What "Terbitkan sekarang" does to the families of a result announcement; '' for a general one. */
function publishResults(results: AnnouncementDetail['results'], t: TFunction): string {
    if (results === null) return '';

    return results.ready > 0
        ? t('Pengumuman.dialog.publishResults', { count: results.ready })
        : t('Pengumuman.dialog.publishNoResults');
}

function stateHint({ state, publishWhen }: AnnouncementDetail, approver: boolean, t: TFunction): string {
    if (state === 'draft') return t(approver ? 'Pengumuman.detail.draftHint' : 'Pengumuman.detail.draftHintWriter');
    if (state === 'live') return t('Pengumuman.detail.liveHint');

    return t('Pengumuman.detail.scheduledHint', { when: publishWhen ?? '' });
}

function Versions({ versions }: { versions: AnnouncementVersion[] }) {
    const t = useT();

    return (
        <Tabs defaultValue="id">
            {versions.length > 1 && (
                <TabsList>
                    {versions.map(({ locale }) => (
                        <TabsTrigger key={locale} value={locale}>
                            {t(`Pengumuman.languages.${locale}`)}
                        </TabsTrigger>
                    ))}
                </TabsList>
            )}
            {versions.map((version) => (
                <TabsContent key={version.locale} value={version.locale} className="mt-2 flex min-w-0 flex-col gap-4">
                    {!version.translated && (
                        <p className="text-sm text-muted-foreground">{t('Pengumuman.preview.noTranslation')}</p>
                    )}
                    <article
                        lang={version.locale}
                        dir={version.dir}
                        className="flex min-w-0 flex-col gap-3 rounded-lg border p-4 sm:p-6"
                    >
                        <h3 className="text-2xl font-bold tracking-tight text-balance wrap-anywhere">
                            {version.title}
                        </h3>
                        <div className={bodyClass} dangerouslySetInnerHTML={{ __html: version.html }} />
                    </article>
                </TabsContent>
            ))}
        </Tabs>
    );
}

function Results({ results, url }: { results: NonNullable<AnnouncementDetail['results']>; url: string | null }) {
    const t = useT();
    const rows: Array<[string, number]> = [
        ['total', results.total],
        ['draft', results.total - results.ready - results.shown],
        ['ready', results.ready],
        ['shown', results.shown],
    ];

    return (
        <Card data-testid="hasil-di-pengumuman">
            <CardHeader>
                <CardTitle>{t('Pengumuman.results.title')}</CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-4 text-sm">
                {results.total === 0 ? (
                    <p className="text-muted-foreground">{t('Pengumuman.results.none')}</p>
                ) : (
                    <dl className="grid gap-2">
                        {rows.map(([key, count]) => (
                            <div key={key} className="flex items-baseline justify-between gap-4">
                                <dt className="text-muted-foreground">{t(`Pengumuman.results.${key}`)}</dt>
                                <dd className="font-medium tabular-nums">{count}</dd>
                            </div>
                        ))}
                    </dl>
                )}
                {url && (
                    <Button asChild variant="outline" className="h-11 sm:h-9">
                        <Link href={url}>{t('Pengumuman.form.resultLink')}</Link>
                    </Button>
                )}
            </CardContent>
        </Card>
    );
}

function Info({ announcement }: { announcement: AnnouncementDetail }) {
    const t = useT();
    const unknown = t('Pengumuman.detail.unknown');
    const rows: Array<[string, ReactNode]> = [
        ['status', <StateBadge key="status" row={announcement} />],
        ['kind', t(`Pengumuman.kind.${announcement.kind}`)],
        ['wave', announcement.wave ?? t('Pengumuman.everyWave')],
        ['address', `/pengumuman/${announcement.slug}`],
        ['writer', announcement.writer ?? unknown],
        ...(announcement.state === 'draft'
            ? []
            : [['approver', announcement.approver ?? unknown] as [string, ReactNode]]),
        ['updated', announcement.updated ?? unknown],
    ];

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('Pengumuman.detail.info')}</CardTitle>
            </CardHeader>
            <CardContent>
                <dl className="grid gap-3 text-sm">
                    {rows.map(([key, value]) => (
                        <div key={key} className="grid gap-0.5">
                            <dt className="text-muted-foreground">{t(`Pengumuman.detail.${key}`)}</dt>
                            <dd className="font-medium wrap-anywhere">{value}</dd>
                        </div>
                    ))}
                </dl>
            </CardContent>
        </Card>
    );
}

function Steps({ steps }: { steps: AnnouncementStep[] }) {
    const t = useT();

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('Pengumuman.detail.steps')}</CardTitle>
            </CardHeader>
            <CardContent>
                {steps.length === 0 ? (
                    <p className="text-sm text-muted-foreground">{t('Pengumuman.detail.noSteps')}</p>
                ) : (
                    <ol className="grid gap-3 text-sm" data-testid="riwayat-pengumuman">
                        {steps.map((step) => (
                            <li key={step.id} className="grid gap-0.5 border-s-2 ps-3">
                                <span className="font-medium">{step.label}</span>
                                <span className="text-muted-foreground">
                                    {[step.actor, step.when].filter(Boolean).join(' · ')}
                                </span>
                                {step.reason && (
                                    <span className="wrap-anywhere">
                                        {t('Pengumuman.detail.reason', { reason: step.reason })}
                                    </span>
                                )}
                            </li>
                        ))}
                    </ol>
                )}
            </CardContent>
        </Card>
    );
}

Detail.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
