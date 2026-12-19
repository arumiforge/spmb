import { useForm } from '@inertiajs/react';
import { useState, type FormEvent, type ReactElement, type ReactNode } from 'react';

import { Button } from '@/components/ui/button';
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

export type ReasonData = Record<string, string | number> & { reason: string };

export interface ReasonDialogProps {
    id: string;
    trigger: ReactElement;
    title: string;
    description: string;
    confirmLabel: string;
    action: string;
    method: 'post' | 'put' | 'delete';
    destructive?: boolean;
    /** Extra values sent with the reason (the class and wave ids). */
    initial?: Record<string, string | number>;
    /** Extra fields above the reason, given the current values and a setter. */
    children?: (
        data: ReasonData,
        set: (key: string, value: string | number) => void,
        errors: Record<string, string>,
    ) => ReactNode;
}

/**
 * A change that needs a reason (D-251): cancel, restore, delete, class and wave. The reason is kept in the history;
 * server errors (no reason, full wave) show in the dialog, which stays open until the change is saved.
 */
export function ReasonDialog({
    id,
    trigger,
    title,
    description,
    confirmLabel,
    action,
    method,
    destructive = false,
    initial = {},
    children,
}: ReasonDialogProps) {
    const t = useT();
    const [open, setOpen] = useState(false);
    const form = useForm<ReasonData>({ ...initial, reason: '' });
    const errors = form.errors as Record<string, string>;
    const reasonError = errors.reason;
    const generalError = errors.form;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(method, action, {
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
            <DialogContent>
                <form onSubmit={submit} className="flex flex-col gap-4" noValidate>
                    <DialogHeader>
                        <DialogTitle>{title}</DialogTitle>
                        <DialogDescription>{description}</DialogDescription>
                    </DialogHeader>
                    {children?.(form.data, (key, value) => form.setData(key, value as never), errors)}
                    <div className="flex flex-col gap-2">
                        <Label htmlFor={`${id}-reason`}>{t('PendaftaranStafDetail.ui.reason.label')}</Label>
                        <Textarea
                            id={`${id}-reason`}
                            name="reason"
                            required
                            maxLength={500}
                            rows={3}
                            value={form.data.reason}
                            placeholder={t('PendaftaranStafDetail.ui.reason.placeholder')}
                            aria-invalid={reasonError ? true : undefined}
                            aria-describedby={`${id}-reason-hint${reasonError ? ` ${id}-reason-error` : ''}`}
                            onChange={(event) => form.setData('reason', event.target.value)}
                        />
                        <p id={`${id}-reason-hint`} className="text-sm text-muted-foreground">
                            {t('PendaftaranStafDetail.ui.reason.hint')}
                        </p>
                        {reasonError ? (
                            <p id={`${id}-reason-error`} className="text-sm text-destructive" role="alert">
                                {reasonError}
                            </p>
                        ) : null}
                    </div>
                    {generalError ? (
                        <p className="text-sm text-destructive" role="alert">
                            {generalError}
                        </p>
                    ) : null}
                    <DialogFooter className="gap-2">
                        <Button type="button" variant="outline" onClick={() => setOpen(false)}>
                            {t('PendaftaranStafDetail.ui.reason.cancelButton')}
                        </Button>
                        <Button
                            type="submit"
                            variant={destructive ? 'destructive' : 'default'}
                            disabled={form.processing}
                        >
                            {confirmLabel}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
