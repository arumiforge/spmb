import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { TextDialog } from '@modules/Tes/Pages/persetujuan/TextDialog';

import { AnnouncementStatus } from './pengumuman/AnnouncementStatus';
import { ApproveDialog } from './pengumuman/ApproveDialog';
import { bodyClass } from './pengumuman/body';
import type { PengumumanDetailProps } from './pengumuman/types';

/**
 * One announcement (/admin/pengumuman/<id>, pengumuman.kelola): the preview as the website shows it (one tab per
 * switched-on language), its details and the buttons its state allows. Approvers (pengumuman.setujui) get "Setujui
 * dan jadwalkan" (publish time), "Kembalikan ke draf" (reason) and "Terbitkan sekarang"; a draft can be deleted.
 * A result announcement links to Hasil Seleksi, where its audience and results are set.
 */
export default function PengumumanDetail() {
    const { announcement, approveAt, timezone, limits, canApprove, links, errors } =
        usePage<PengumumanDetailProps>().props;
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [busy, setBusy] = useState(false);
    const [approving, setApproving] = useState(false);
    const [returning, setReturning] = useState(false);

    const post = (url: string, data: Record<string, string>, onSuccess?: () => void) => {
        setBusy(true);
        router.post(url, data, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => onSuccess?.(),
            onFinish: () => setBusy(false),
        });
    };

    const publishNow = async () => {
        if (!links.publish) return;
        const ok = await confirm({
            title: t('Pengumuman.publishTitle', [announcement.title]),
            description: (
                <>
                    {t('Pengumuman.publishText')}
                    {announcement.kind === 'result' && <> {t('Pengumuman.publishResult')}</>}
                </>
            ),
            confirmLabel: t('Pengumuman.publishConfirm'),
        });
        if (ok) post(links.publish, {});
    };

    const remove = async () => {
        if (!links.delete) return;
        const ok = await confirm({
            title: t('Pengumuman.deleteTitle', [announcement.title]),
            description: t('Pengumuman.deleteText'),
            confirmLabel: t('Pengumuman.deleteConfirm'),
            tone: 'destructive',
        });
        if (ok) post(links.delete, {});
    };

    const hint =
        announcement.state === 'draft'
            ? t(canApprove ? 'Pengumuman.draftHint' : 'Pengumuman.draftHintWriter')
            : announcement.state === 'scheduled'
              ? t('Pengumuman.scheduledHint', [announcement.publishWhen ?? ''])
              : t('Pengumuman.liveHint');

    const details: Array<[string, ReactNode]> = [
        [t('Pengumuman.metaKind'), t(`Pengumuman.kind.${announcement.kind}`)],
        [t('Pengumuman.metaWave'), announcement.wave ?? t('Pengumuman.everyWave')],
        [t('Pengumuman.metaStatus'), <AnnouncementStatus key="status" row={announcement} />],
        [t('Pengumuman.metaAddress'), <span className="break-all">/pengumuman/{announcement.slug}</span>],
        [t('Pengumuman.metaWriter'), announcement.writer ?? '–'],
    ];
    if (announcement.approver) details.push([t('Pengumuman.metaApprover'), announcement.approver]);
    if (announcement.updated) details.push([t('Pengumuman.metaUpdated'), announcement.updated]);

    return (
        <div className="flex min-w-0 flex-col gap-6">
            <div className="flex flex-wrap items-center gap-2" data-testid="announcement-actions">
                <Button asChild variant="outline">
                    <a href={links.back}>
                        <Icon name="arrow-left-01-round" className="rtl:-scale-x-100" />
                        {t('Pengumuman.back')}
                    </a>
                </Button>
                <Button asChild variant="outline">
                    <a href={links.edit}>
                        <Icon name="edit-02" />
                        {t('Pengumuman.edit')}
                    </a>
                </Button>
                {links.approve && (
                    <Button type="button" onClick={() => setApproving(true)} disabled={busy}>
                        <Icon name="checkmark-badge-01" />
                        {t('Pengumuman.approve')}
                    </Button>
                )}
                {links.publish && (
                    <Button
                        type="button"
                        variant={links.approve ? 'outline' : 'default'}
                        onClick={publishNow}
                        disabled={busy}
                    >
                        <Icon name="megaphone-01" />
                        {t('Pengumuman.publishNow')}
                    </Button>
                )}
                {links.return && (
                    <Button type="button" variant="outline" onClick={() => setReturning(true)} disabled={busy}>
                        <Icon name="link-backward" className="rtl:-scale-x-100" />
                        {t('Pengumuman.return')}
                    </Button>
                )}
                {links.public && (
                    <Button asChild variant="outline">
                        <a href={links.public} target="_blank" rel="noopener">
                            <Icon name="global" />
                            {t('Pengumuman.viewPublic')}
                        </a>
                    </Button>
                )}
                {links.delete && (
                    <Button type="button" variant="ghost" className="text-destructive" onClick={remove} disabled={busy}>
                        <Icon name="delete-02" />
                        {t('Pengumuman.delete')}
                    </Button>
                )}
            </div>

            <Notice tone={announcement.state === 'live' ? 'success' : 'info'}>
                <span data-testid="state-hint">{hint}</span>
            </Notice>

            {links.hasilSeleksi && (
                <Notice tone="info">
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <span>{t('Pengumuman.resultNotice')}</span>
                        <Button asChild size="sm" variant="outline" className="self-start">
                            <a href={links.hasilSeleksi}>{t('Pengumuman.resultLink')}</a>
                        </Button>
                    </div>
                </Notice>
            )}

            <div className="grid min-w-0 gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
                <Card className="min-w-0">
                    <CardHeader>
                        <CardTitle>{t('Pengumuman.preview')}</CardTitle>
                        <CardDescription>{t('Pengumuman.previewIntro')}</CardDescription>
                    </CardHeader>
                    <CardContent className="min-w-0">
                        <Tabs defaultValue="id">
                            {announcement.versions.length > 1 && (
                                <TabsList>
                                    {announcement.versions.map((version) => (
                                        <TabsTrigger key={version.locale} value={version.locale}>
                                            {version.label}
                                        </TabsTrigger>
                                    ))}
                                </TabsList>
                            )}
                            {announcement.versions.map((version) => (
                                <TabsContent
                                    key={version.locale}
                                    value={version.locale}
                                    className="mt-2 flex min-w-0 flex-col gap-4"
                                >
                                    {!version.translated && (
                                        <p className="text-sm text-muted-foreground">{t('Pengumuman.noTranslation')}</p>
                                    )}
                                    <article
                                        lang={version.locale}
                                        dir={version.dir}
                                        className="flex min-w-0 flex-col gap-3 rounded-lg border p-4 sm:p-6"
                                    >
                                        <h2 className="text-2xl font-bold tracking-tight text-balance">
                                            {version.title}
                                        </h2>
                                        <div
                                            className={cn(bodyClass)}
                                            dangerouslySetInnerHTML={{ __html: version.html }}
                                        />
                                    </article>
                                </TabsContent>
                            ))}
                        </Tabs>
                    </CardContent>
                </Card>

                <Card className="h-fit">
                    <CardHeader>
                        <CardTitle>{t('Pengumuman.details')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <dl className="grid gap-3 text-sm">
                            {details.map(([label, value]) => (
                                <div key={label} className="grid gap-0.5">
                                    <dt className="text-muted-foreground">{label}</dt>
                                    <dd className="font-medium">{value}</dd>
                                </div>
                            ))}
                        </dl>
                    </CardContent>
                </Card>
            </div>

            {links.approve && (
                <ApproveDialog
                    key={approveAt}
                    open={approving}
                    onOpenChange={setApproving}
                    title={announcement.title}
                    initial={approveAt}
                    timezone={timezone}
                    error={errors?.publish_at ?? null}
                    busy={busy}
                    onSubmit={(publishAt) => post(links.approve!, { publish_at: publishAt }, () => setApproving(false))}
                />
            )}
            {links.return && (
                <TextDialog
                    open={returning}
                    onOpenChange={setReturning}
                    title={t('Pengumuman.returnTitle', [announcement.title])}
                    description={t('Pengumuman.returnText')}
                    label={t('Pengumuman.reasonLabel')}
                    help={t('Pengumuman.reasonHelp')}
                    minLength={limits.reasonMin}
                    maxLength={limits.reasonMax}
                    tooShort={t('Pengumuman.reasonRequired', [limits.reasonMin])}
                    tooLong={t('Pengumuman.reasonTooLong', [limits.reasonMax])}
                    submitLabel={t('Pengumuman.return')}
                    submitIcon="link-backward"
                    cancelLabel={t('Pengumuman.cancel')}
                    error={errors?.alasan ?? null}
                    busy={busy}
                    onSubmit={(reason) => post(links.return!, { alasan: reason }, () => setReturning(false))}
                />
            )}
            {dialog}
        </div>
    );
}

PengumumanDetail.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
