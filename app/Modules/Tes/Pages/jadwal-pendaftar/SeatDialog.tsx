import { useForm } from '@inertiajs/react';
import { useState, type FormEvent, type ReactElement } from 'react';

import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useT } from '@/lib/i18n';

import { SessionPicker } from './SessionPicker';
import type { ReasonLimits, SessionChoice } from './types';

export interface SeatDialogProps {
    id: string;
    trigger: ReactElement;
    title: string;
    description: string;
    submitLabel: string;
    action: string;
    /** The sessions to choose from; null for a change without a session (out of the schedule). */
    choices: SessionChoice[] | null;
    canManage: boolean;
    reasonRequired: boolean;
    reasonLimits: ReasonLimits;
    destructive?: boolean;
}

interface SeatForm {
    session: number | null;
    allow_full: boolean;
    reason: string;
}

/**
 * One seat change (D-059, D-064): a session from the searchable list and a reason. The tick for a full session shows
 * only to staff who manage the schedule and only while a full session is chosen; the server decides again. The dialog
 * stays open with the server's message until the change is saved.
 */
export function SeatDialog({
    id,
    trigger,
    title,
    description,
    submitLabel,
    action,
    choices,
    canManage,
    reasonRequired,
    reasonLimits,
    destructive = false,
}: SeatDialogProps) {
    const t = useT();
    const [open, setOpen] = useState(false);
    const form = useForm<SeatForm>({ session: null, allow_full: false, reason: '' });
    const chosenFull = choices?.find((choice) => choice.id === form.data.session)?.full === true;
    const reasonError = form.errors.reason;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit('post', action, {
            preserveScroll: true,
            onSuccess: () => {
                setOpen(false);
                form.reset();
            },
        });
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);
                if (!next) {
                    form.reset();
                    form.clearErrors();
                }
            }}
        >
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent className="max-h-[90dvh] overflow-y-auto">
                <form onSubmit={submit} className="flex min-w-0 flex-col gap-4" noValidate>
                    <DialogHeader>
                        <DialogTitle>{title}</DialogTitle>
                        <DialogDescription>{description}</DialogDescription>
                    </DialogHeader>
                    {choices ? (
                        <SessionPicker
                            id={`${id}-session`}
                            choices={choices}
                            value={form.data.session}
                            canPickFull={canManage}
                            error={form.errors.session}
                            onChange={(choice) =>
                                form.setData((data) => ({ ...data, session: choice.id, allow_full: false }))
                            }
                        />
                    ) : null}
                    {canManage && chosenFull ? (
                        <div className="flex items-start gap-3">
                            <Checkbox
                                id={`${id}-allow-full`}
                                checked={form.data.allow_full}
                                aria-describedby={`${id}-allow-full-hint`}
                                onCheckedChange={(checked) => form.setData('allow_full', checked === true)}
                            />
                            <div className="flex min-w-0 flex-col gap-1">
                                <Label htmlFor={`${id}-allow-full`}>{t('TesJadwalPendaftar.ui.allowFull')}</Label>
                                <p id={`${id}-allow-full-hint`} className="text-sm text-muted-foreground">
                                    {t('TesJadwalPendaftar.ui.allowFullHint')}
                                </p>
                            </div>
                        </div>
                    ) : null}
                    <div className="flex flex-col gap-2">
                        <Label htmlFor={`${id}-reason`}>
                            {t(`TesJadwalPendaftar.ui.reason.${reasonRequired ? 'label' : 'optional'}`)}
                        </Label>
                        <Textarea
                            id={`${id}-reason`}
                            name="reason"
                            required={reasonRequired}
                            maxLength={reasonLimits.max}
                            rows={3}
                            value={form.data.reason}
                            placeholder={t('TesJadwalPendaftar.ui.reason.placeholder')}
                            aria-invalid={reasonError ? true : undefined}
                            aria-describedby={`${id}-reason-hint${reasonError ? ` ${id}-reason-error` : ''}`}
                            onChange={(event) => form.setData('reason', event.target.value)}
                        />
                        <p id={`${id}-reason-hint`} className="text-sm text-muted-foreground">
                            {t('TesJadwalPendaftar.ui.reason.hint', { min: reasonLimits.min })}
                        </p>
                        {reasonError ? (
                            <p id={`${id}-reason-error`} className="text-sm text-destructive" role="alert">
                                {reasonError}
                            </p>
                        ) : null}
                    </div>
                    <DialogFooter className="gap-2">
                        <Button type="button" variant="outline" onClick={() => setOpen(false)}>
                            {t('TesJadwalPendaftar.ui.actions.cancel')}
                        </Button>
                        <Button
                            type="submit"
                            variant={destructive ? 'destructive' : 'default'}
                            disabled={form.processing}
                        >
                            {submitLabel}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
