import { useState, type FormEvent } from 'react';

import { Notice } from '@/components/admin/Notice';
import { StatusBadge, useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { TextDialog } from '@modules/Tes/Pages/persetujuan/TextDialog';

import { isClosed } from './logic';
import { useWhoText } from './useWhoText';
import type { WorkspaceProps } from './types';

/** Posts to the server; `onSuccess` runs when the request went through (e.g. to close a dialog). */
export type PostFn = (url: string, data: Record<string, string>, onSuccess?: () => void) => void;

type ReasonAction = 'exception' | 'withdraw' | 'cancel' | 'reopen' | 'interview';

interface SummaryTabProps extends Pick<
    WorkspaceProps,
    'reregistration' | 'blockers' | 'links' | 'access' | 'limits' | 'registration'
> {
    errors: Record<string, string>;
    busy: boolean;
    post: PostFn;
}

/**
 * Ringkasan: the re-registration status with who started and confirmed it, the exception or stop reason, what
 * still blocks "Sudah daftar ulang", the actions the user may take and the staff notes.
 */
export function SummaryTab({
    registration,
    reregistration,
    blockers,
    links,
    access,
    limits,
    errors,
    busy,
    post,
}: SummaryTabProps) {
    const t = useT();
    const who = useWhoText();
    const { confirm, dialog } = useConfirm();
    const [action, setAction] = useState<ReasonAction | null>(null);
    const [notes, setNotes] = useState(reregistration.notes);
    const closed = isClosed(reregistration.status);
    const stopped = reregistration.status === 'mengundurkan_diri' || reregistration.status === 'batal';

    const confirmNow = async () => {
        if (!links.confirm) return;
        if (blockers.length > 0) {
            if (access.approve) setAction('exception');
            return;
        }
        const ok = await confirm({
            title: t('DaftarUlang.confirmTitle', [registration.name]),
            description: t('DaftarUlang.confirmText'),
            confirmLabel: t('DaftarUlang.confirm'),
            cancelLabel: t('DaftarUlang.cancelButton'),
        });
        if (ok) post(links.confirm, {});
    };

    const start = () => {
        if (links.start) post(links.start, {});
    };

    const saveNotes = (event: FormEvent) => {
        event.preventDefault();
        if (links.notes) post(links.notes, { notes });
    };

    const dialogs: Record<
        ReasonAction,
        { url: string | null; title: string; text: string; submit: string; icon: IconName; destructive?: boolean }
    > = {
        exception: {
            url: links.confirm,
            title: t('DaftarUlang.exceptionTitle', [registration.name]),
            text: t('DaftarUlang.exceptionText'),
            submit: t('DaftarUlang.exceptionSubmit'),
            icon: 'checkmark-badge-01',
        },
        withdraw: {
            url: links.withdraw,
            title: t('DaftarUlang.withdrawTitle', [registration.name]),
            text: t('DaftarUlang.withdrawText'),
            submit: t('DaftarUlang.withdraw'),
            icon: 'user-remove-01',
            destructive: true,
        },
        cancel: {
            url: links.cancel,
            title: t('DaftarUlang.cancelTitle', [registration.name]),
            text: t('DaftarUlang.cancelText'),
            submit: t('DaftarUlang.cancel'),
            icon: 'cancel-01',
            destructive: true,
        },
        reopen: {
            url: links.reopen,
            title: t('DaftarUlang.reopenTitle', [registration.name]),
            text: t('DaftarUlang.reopenText'),
            submit: t('DaftarUlang.reopen'),
            icon: 'repeat',
        },
        interview: {
            url: links.interviewException,
            title: t('DaftarUlang.interviewExceptionTitle', [registration.name]),
            text: t('DaftarUlang.interviewExceptionText'),
            submit: t('DaftarUlang.interviewException'),
            icon: 'user-check-01',
        },
    };
    const open = action ? dialogs[action] : null;

    return (
        <div className="grid min-w-0 gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
            <div className="flex min-w-0 flex-col gap-6">
                <Card>
                    <CardHeader>
                        <CardTitle>
                            <h2>{t('DaftarUlang.summary.title')}</h2>
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-4">
                        <dl className="grid gap-3 text-sm sm:grid-cols-2">
                            <div className="grid gap-1">
                                <dt className="text-muted-foreground">{t('DaftarUlang.summary.status')}</dt>
                                <dd>
                                    <StatusBadge group="reregistration" status={reregistration.status} />
                                </dd>
                            </div>
                            {reregistration.started && (
                                <div className="grid gap-1">
                                    <dt className="text-muted-foreground">{t('DaftarUlang.summary.started')}</dt>
                                    <dd>{who(reregistration.started)}</dd>
                                </div>
                            )}
                            {reregistration.confirmed && (
                                <div className="grid gap-1">
                                    <dt className="text-muted-foreground">{t('DaftarUlang.summary.confirmed')}</dt>
                                    <dd>{who(reregistration.confirmed)}</dd>
                                </div>
                            )}
                            {reregistration.proofNumber && (
                                <div className="grid gap-1">
                                    <dt className="text-muted-foreground">{t('DaftarUlang.summary.proofNumber')}</dt>
                                    <dd className="font-mono font-semibold">{reregistration.proofNumber}</dd>
                                </div>
                            )}
                        </dl>
                        {reregistration.exceptionReason && (
                            <Notice tone="warning">
                                <span className="font-medium">
                                    {t(
                                        stopped
                                            ? 'DaftarUlang.summary.stopReason'
                                            : 'DaftarUlang.summary.exceptionReason',
                                    )}
                                </span>{' '}
                                <span data-testid="exception-reason">{reregistration.exceptionReason}</span>
                            </Notice>
                        )}
                    </CardContent>
                </Card>

                {!closed && (
                    <Card>
                        <CardHeader>
                            <CardTitle>
                                <h2>{t('DaftarUlang.blockers.title')}</h2>
                            </CardTitle>
                            <CardDescription>{t('DaftarUlang.blockers.intro')}</CardDescription>
                        </CardHeader>
                        <CardContent>
                            {blockers.length === 0 ? (
                                <Notice tone="success">{t('DaftarUlang.blockers.none')}</Notice>
                            ) : (
                                <ul
                                    className="flex flex-col gap-2 text-sm"
                                    aria-label={t('DaftarUlang.blockers.title')}
                                >
                                    {blockers.map((blocker) => (
                                        <li key={blocker} className="flex items-start gap-2">
                                            <Icon
                                                name="alert-02"
                                                className="mt-0.5 shrink-0 text-amber-700 dark:text-amber-300"
                                            />
                                            <span>{blocker}</span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>
                )}
            </div>

            <div className="flex min-w-0 flex-col gap-6">
                <Card>
                    <CardHeader>
                        <CardTitle>
                            <h2>{t('DaftarUlang.actions.title')}</h2>
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-2" data-testid="workspace-actions">
                        {links.start && (
                            <Button type="button" size="lg" onClick={start} disabled={busy}>
                                <Icon name="play" />
                                {t('DaftarUlang.start')}
                            </Button>
                        )}
                        {links.confirm && (
                            <>
                                <Button
                                    type="button"
                                    size="lg"
                                    onClick={confirmNow}
                                    disabled={busy || (blockers.length > 0 && !access.approve)}
                                >
                                    <Icon name="checkmark-badge-01" />
                                    {t(blockers.length > 0 ? 'DaftarUlang.confirmException' : 'DaftarUlang.confirm')}
                                </Button>
                                {blockers.length > 0 && !access.approve && (
                                    <p className="text-sm text-muted-foreground">{t('DaftarUlang.confirmBlocked')}</p>
                                )}
                            </>
                        )}
                        {links.proof && (
                            <Button asChild size="lg">
                                <a href={links.proof} target="_blank" rel="noopener noreferrer">
                                    <Icon name="file-download" />
                                    {t('DaftarUlang.proof')}
                                </a>
                            </Button>
                        )}
                        {links.interviewException && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setAction('interview')}
                                disabled={busy}
                            >
                                <Icon name="user-check-01" />
                                {t('DaftarUlang.interviewException')}
                            </Button>
                        )}
                        {links.reopen && (
                            <Button type="button" variant="outline" onClick={() => setAction('reopen')} disabled={busy}>
                                <Icon name="repeat" />
                                {t('DaftarUlang.reopen')}
                            </Button>
                        )}
                        {links.withdraw && (
                            <Button
                                type="button"
                                variant="ghost"
                                className="text-destructive"
                                onClick={() => setAction('withdraw')}
                                disabled={busy}
                            >
                                <Icon name="user-remove-01" />
                                {t('DaftarUlang.withdraw')}
                            </Button>
                        )}
                        {links.cancel && (
                            <Button
                                type="button"
                                variant="ghost"
                                className="text-destructive"
                                onClick={() => setAction('cancel')}
                                disabled={busy}
                            >
                                <Icon name="cancel-01" />
                                {t('DaftarUlang.cancel')}
                            </Button>
                        )}
                        {closed && !links.reopen && !links.proof && (
                            <p className="text-sm text-muted-foreground">{t('DaftarUlang.closedHint')}</p>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>
                            <h2>{t('DaftarUlang.notes.title')}</h2>
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form className="flex flex-col gap-2" onSubmit={saveNotes} noValidate>
                            <Label htmlFor="catatan-daftar-ulang">{t('DaftarUlang.notes.label')}</Label>
                            <Textarea
                                id="catatan-daftar-ulang"
                                value={notes}
                                rows={4}
                                maxLength={limits.notesMax}
                                readOnly={!links.notes}
                                aria-invalid={errors.notes ? true : undefined}
                                aria-describedby="catatan-daftar-ulang-help"
                                onChange={(event) => setNotes(event.target.value)}
                            />
                            {errors.notes ? (
                                <p id="catatan-daftar-ulang-help" role="alert" className="text-sm text-destructive">
                                    {errors.notes}
                                </p>
                            ) : (
                                <p id="catatan-daftar-ulang-help" className="text-sm text-muted-foreground">
                                    {t('DaftarUlang.notes.help')}
                                </p>
                            )}
                            {links.notes && (
                                <Button type="submit" variant="outline" className="self-start" disabled={busy}>
                                    <Icon name="floppy-disk" />
                                    {t('DaftarUlang.notes.save')}
                                </Button>
                            )}
                        </form>
                    </CardContent>
                </Card>
            </div>

            {open && open.url && (
                <TextDialog
                    key={action}
                    open
                    onOpenChange={(value) => {
                        if (!value) setAction(null);
                    }}
                    title={open.title}
                    description={
                        action === 'exception' ? (
                            <>
                                {open.text}
                                <ul className="mt-2 list-disc ps-5">
                                    {blockers.map((blocker) => (
                                        <li key={blocker}>{blocker}</li>
                                    ))}
                                </ul>
                            </>
                        ) : (
                            open.text
                        )
                    }
                    label={t('DaftarUlang.reasonLabel')}
                    help={t('DaftarUlang.reasonHelp', [limits.reasonMin])}
                    minLength={limits.reasonMin}
                    maxLength={limits.reasonMax}
                    tooShort={t('DaftarUlang.reasonRequired', [limits.reasonMin])}
                    tooLong={t('DaftarUlang.reasonTooLong', [limits.reasonMax])}
                    submitLabel={open.submit}
                    submitIcon={open.icon}
                    cancelLabel={t('DaftarUlang.cancelButton')}
                    tone={open.destructive ? 'destructive' : 'default'}
                    error={errors.reason ?? null}
                    busy={busy}
                    onSubmit={(reason) => post(open.url!, { reason }, () => setAction(null))}
                />
            )}
            {dialog}
        </div>
    );
}
