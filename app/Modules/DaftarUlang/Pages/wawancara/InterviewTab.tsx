import { router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useId, useMemo, useRef, useState, type FormEvent } from 'react';

import { Notice } from '@/components/admin/Notice';
import { EmptyState, StatusBadge, useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Icon } from '@/icons/Icon';
import { translate } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import type { WorkspaceTabProps } from '../workspace/tab-types';
import { GuardianSection, type Tx } from './GuardianSection';
import { checkForm, payload } from './income';
import type { GuardianAnswers, InterviewForm, InterviewTabProps } from './types';

function formFromProps(props: InterviewTabProps): InterviewForm {
    return {
        answers: Object.fromEntries(props.guardians.map((guardian) => [String(guardian.id), { ...guardian.answers }])),
        notes: props.interview.notes,
    };
}

/** "Buka lagi": the reason goes into the registration history and the audit log. */
function ReopenDialog({
    open,
    onOpenChange,
    tx,
    min,
    max,
    error,
    busy,
    onSubmit,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    tx: Tx;
    min: number;
    max: number;
    error?: string;
    busy: boolean;
    onSubmit: (reason: string) => void;
}) {
    const id = useId();
    const [reason, setReason] = useState('');
    const [local, setLocal] = useState<string | null>(null);
    const shown = local ?? error ?? null;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const value = reason.trim();
        if (value.length < min) return setLocal(tx('error.reasonShort', [min]));
        if (value.length > max) return setLocal(tx('error.reasonLong', [max]));
        setLocal(null);
        onSubmit(value);
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{tx('tab.reopenTitle')}</DialogTitle>
                    <DialogDescription>{tx('tab.reopenText')}</DialogDescription>
                </DialogHeader>
                <form className="flex flex-col gap-4" onSubmit={submit} noValidate>
                    <div className="flex flex-col gap-2">
                        <Label htmlFor={id}>{tx('tab.reason')}</Label>
                        <Textarea
                            id={id}
                            rows={3}
                            value={reason}
                            maxLength={max + 50}
                            aria-invalid={shown ? true : undefined}
                            aria-describedby={`${id}-help${shown ? ` ${id}-error` : ''}`}
                            onChange={(event) => setReason(event.target.value)}
                        />
                        <p id={`${id}-help`} className="text-sm text-muted-foreground">
                            {tx('tab.reasonHelp', [min])}
                        </p>
                        {shown && (
                            <p id={`${id}-error`} role="alert" className="text-sm text-destructive">
                                {shown}
                            </p>
                        )}
                    </div>
                    <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button
                            type="button"
                            variant="outline"
                            className="h-11 sm:h-9"
                            onClick={() => onOpenChange(false)}
                            disabled={busy}
                        >
                            {tx('tab.cancel')}
                        </Button>
                        <Button
                            type="submit"
                            className="h-11 sm:h-9"
                            disabled={busy}
                            data-testid="wawancara-reopen-save"
                        >
                            <Icon
                                name={busy ? 'loading' : 'square-unlock-02'}
                                className={busy ? 'animate-spin' : undefined}
                            />
                            {tx('tab.reopen')}
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}

/**
 * Wawancara tab of the re-registration workspace (D-126, D-161), only sent to staff with the interview
 * permission. One section per parent or guardian; "Simpan draf" keeps whatever is filled in (resume later),
 * "Selesai" checks every guardian's income status (an amount or a band when there is income) and finishes,
 * "Buka lagi" asks for a reason. With wawancara.view only, everything is read-only. The browser warns before
 * leaving with unsaved answers.
 */
export function InterviewTab({ tab }: WorkspaceTabProps<InterviewTabProps>) {
    const props = tab.props;
    const { errors: serverErrors } = usePage<SharedProps & { errors?: Record<string, string> }>().props;
    const tx: Tx = useCallback((key, replacements) => translate(props.text, key, replacements), [props.text]);
    const { confirm, dialog } = useConfirm();
    const notesId = useId();

    const initial = useMemo(() => formFromProps(props), [props]);
    const signature = JSON.stringify(initial);
    const [form, setForm] = useState<InterviewForm>(initial);
    const [local, setLocal] = useState<Record<string, string> | null>(null);
    const [busy, setBusy] = useState<'save' | 'finish' | 'reopen' | null>(null);
    const [reopening, setReopening] = useState(false);
    const savingRef = useRef(false);

    // Fresh answers from the server (after a save, or another officer's) replace the form.
    const [source, setSource] = useState(signature);
    if (source !== signature) {
        setSource(signature);
        setForm(initial);
        setLocal(null);
    }

    const dirty = JSON.stringify(form) !== signature;
    const editable = props.editable && !props.readOnly;

    // Unsaved answers: the browser asks on reload or close, and Inertia links ask before leaving.
    useEffect(() => {
        if (!dirty || !editable) return;
        const onUnload = (event: BeforeUnloadEvent) => {
            event.preventDefault();
            event.returnValue = '';
        };
        window.addEventListener('beforeunload', onUnload);
        const off = router.on('before', (event) => {
            if (savingRef.current || event.detail.visit.method !== 'get') return;
            if (!window.confirm(tx('tab.leaveWarning'))) event.preventDefault();
        });
        return () => {
            window.removeEventListener('beforeunload', onUnload);
            off();
        };
    }, [dirty, editable, tx]);

    const errors: Record<string, string> = local ?? serverErrors ?? {};
    const guardianErrors = (id: number) =>
        Object.fromEntries(
            Object.entries(errors)
                .filter(([key]) => key.startsWith(`guardians.${id}.`))
                .map(([key, message]) => [key.slice(`guardians.${id}.`.length), message]),
        );

    const change = (id: number, patch: Partial<GuardianAnswers>) =>
        setForm((current) => ({
            ...current,
            answers: { ...current.answers, [String(id)]: { ...current.answers[String(id)]!, ...patch } },
        }));

    /** Shows the form's problems; true when there are none. */
    const check = (finishing: boolean): boolean => {
        const problems = checkForm(form, finishing, props.limits);
        const messages = Object.fromEntries(
            Object.entries(problems).map(([key, [message, replacements]]) => [key, tx(message, replacements)]),
        );
        const ok = Object.keys(messages).length === 0;
        setLocal(ok ? null : messages);
        return ok;
    };

    const send = (kind: 'save' | 'finish') => {
        setBusy(kind);
        savingRef.current = true;
        router.post(kind === 'finish' ? props.links.finish : props.links.save, payload(form) as never, {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                setBusy(null);
                savingRef.current = false;
            },
        });
    };

    const save = () => {
        if (check(false)) send('save');
    };

    const finish = async () => {
        if (!check(true)) return;
        const ok = await confirm({
            title: tx('tab.finishTitle'),
            description: tx('tab.finishText'),
            confirmLabel: tx('tab.finish'),
            cancelLabel: tx('tab.cancel'),
        });
        if (ok) send('finish');
    };

    const reopen = (reason: string) => {
        setBusy('reopen');
        router.post(
            props.links.reopen,
            { reason },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => setReopening(false),
                onFinish: () => setBusy(null),
            },
        );
    };

    const hasErrors = Object.keys(errors).some((key) => key.startsWith('guardians.') || key === 'notes');
    const statusLabel = tx(`status.${props.status}`);

    return (
        <div className="flex flex-col gap-4" data-testid="wawancara-tab">
            <Card>
                <CardContent className="flex flex-col gap-3">
                    <div className="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
                        <span className="flex items-center gap-2">
                            <span className="text-muted-foreground">{tx('tab.status')}:</span>
                            <StatusBadge group="interview" status={props.status} label={statusLabel} />
                        </span>
                        {props.interview.interviewer && (
                            <span>
                                <span className="text-muted-foreground">{tx('tab.interviewer')}:</span>{' '}
                                {props.interview.interviewer}
                            </span>
                        )}
                        {props.interview.startedAt && (
                            <span>
                                <span className="text-muted-foreground">{tx('tab.startedAt')}:</span>{' '}
                                {props.interview.startedAt}
                            </span>
                        )}
                        {props.interview.finishedAt && (
                            <span>
                                <span className="text-muted-foreground">{tx('tab.finishedAt')}:</span>{' '}
                                {props.interview.finishedAt}
                            </span>
                        )}
                    </div>
                    <p className="flex items-start gap-2 text-sm text-muted-foreground">
                        <Icon name="lock-key" className="mt-0.5 size-4 shrink-0" />
                        {tx('tab.privacy')}
                    </p>
                    {props.readOnly && <Notice tone="info">{tx('tab.readOnly')}</Notice>}
                    {props.status === 'selesai' && !props.readOnly && (
                        <Notice tone="success">{tx('tab.finishedNote')}</Notice>
                    )}
                    {props.status === 'pengecualian_disetujui' && (
                        <Notice tone="warning">
                            {tx('tab.exceptionNote')}
                            {props.interview.exceptionReason && (
                                <span className="mt-1 block">
                                    {tx('tab.exceptionReason')}: {props.interview.exceptionReason}
                                </span>
                            )}
                        </Notice>
                    )}
                    {hasErrors && <Notice tone="error">{tx('tab.checkForm')}</Notice>}
                    {editable && <p className="text-sm">{tx('tab.intro')}</p>}
                </CardContent>
            </Card>

            {props.guardians.length === 0 ? (
                <Card>
                    <CardContent>
                        <EmptyState
                            compact
                            icon="user-multiple"
                            title={tx('tab.noGuardians')}
                            description={tx('tab.noGuardiansText')}
                        />
                    </CardContent>
                </Card>
            ) : (
                <>
                    {props.guardians.map((guardian) => (
                        <GuardianSection
                            key={guardian.id}
                            guardian={guardian}
                            answers={form.answers[String(guardian.id)] ?? guardian.answers}
                            options={props.options}
                            limits={props.limits}
                            errors={guardianErrors(guardian.id)}
                            disabled={!editable}
                            onChange={(patch) => change(guardian.id, patch)}
                            tx={tx}
                        />
                    ))}

                    <Card>
                        <CardContent className="flex flex-col gap-2">
                            <Label htmlFor={notesId}>{tx('tab.notes')}</Label>
                            <Textarea
                                id={notesId}
                                rows={4}
                                value={form.notes}
                                disabled={!editable}
                                maxLength={props.limits.notesMax + 50}
                                aria-invalid={errors.notes ? true : undefined}
                                aria-describedby={`${notesId}-help${errors.notes ? ` ${notesId}-error` : ''}`}
                                onChange={(event) => setForm((current) => ({ ...current, notes: event.target.value }))}
                            />
                            <p id={`${notesId}-help`} className="text-sm text-muted-foreground">
                                {tx('tab.notesHelp', [props.limits.notesMax])}
                            </p>
                            {errors.notes && (
                                <p id={`${notesId}-error`} role="alert" className="text-sm text-destructive">
                                    {errors.notes}
                                </p>
                            )}
                        </CardContent>
                    </Card>
                </>
            )}

            {(editable || props.canReopen) && props.guardians.length > 0 && (
                <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                    {editable && (
                        <>
                            <Button
                                type="button"
                                variant="outline"
                                className="h-11 sm:h-9"
                                disabled={busy !== null}
                                onClick={save}
                                data-testid="wawancara-save"
                            >
                                <Icon
                                    name={busy === 'save' ? 'loading' : 'floppy-disk'}
                                    className={busy === 'save' ? 'animate-spin' : undefined}
                                />
                                {tx('tab.saveDraft')}
                            </Button>
                            <Button
                                type="button"
                                className="h-11 sm:h-9"
                                disabled={busy !== null}
                                onClick={() => void finish()}
                                data-testid="wawancara-finish"
                            >
                                <Icon
                                    name={busy === 'finish' ? 'loading' : 'tick-02'}
                                    className={busy === 'finish' ? 'animate-spin' : undefined}
                                />
                                {tx('tab.finish')}
                            </Button>
                            {dirty && (
                                <span className="text-sm text-muted-foreground" role="status">
                                    {tx('tab.unsaved')}
                                </span>
                            )}
                        </>
                    )}
                    {props.canReopen && (
                        <Button
                            type="button"
                            variant="outline"
                            className="h-11 sm:h-9"
                            onClick={() => setReopening(true)}
                            data-testid="wawancara-reopen"
                        >
                            <Icon name="square-unlock-02" />
                            {tx('tab.reopen')}
                        </Button>
                    )}
                </div>
            )}

            <ReopenDialog
                open={reopening}
                onOpenChange={setReopening}
                tx={tx}
                min={props.limits.reasonMin}
                max={props.limits.reasonMax}
                error={reopening ? serverErrors?.reason : undefined}
                busy={busy === 'reopen'}
                onSubmit={reopen}
            />
            {dialog}
        </div>
    );
}
