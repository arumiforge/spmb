import { router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import type { DefaultValues, FieldValues } from 'react-hook-form';
import type { z } from 'zod';

import { applyServerErrors, useConfirm, useSpmbForm, type ConfirmOptions } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Form } from '@/components/ui/form';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

type VisitData = NonNullable<Parameters<typeof router.post>[1]>;

export interface ChangeDialogProps<TSchema extends z.ZodType<FieldValues, FieldValues>> {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: ReactNode;
    description?: ReactNode;
    /** Post address (pendaftar.kelas, …). */
    action: string;
    schema: TSchema;
    defaultValues: DefaultValues<z.input<TSchema>>;
    submitLabel: ReactNode;
    tone?: 'default' | 'destructive';
    /** Asks once more before sending (status change); return null to send right away. */
    confirmWith?: (values: z.output<TSchema>) => ConfirmOptions | null;
    children: ReactNode;
}

/**
 * A small form in a dialog for one change on the registration detail page (class, wave, status, delete):
 * checks on the client, optionally asks for confirmation, posts with Inertia and shows the server's errors on
 * the same fields. Closes when the change was saved (the page then shows the flash message).
 */
export function ChangeDialog<TSchema extends z.ZodType<FieldValues, FieldValues>>({
    open,
    onOpenChange,
    title,
    description,
    action,
    schema,
    defaultValues,
    submitLabel,
    tone = 'default',
    confirmWith,
    children,
}: ChangeDialogProps<TSchema>) {
    const t = useT();
    const form = useSpmbForm({ schema, defaultValues });
    const { confirm, dialog } = useConfirm();
    const [pending, setPending] = useState(false);

    const close = (next: boolean) => {
        if (!next) {
            form.reset(defaultValues);
        }
        onOpenChange(next);
    };

    const submit = form.handleSubmit(async (values) => {
        const ask = confirmWith?.(values) ?? null;
        if (ask && !(await confirm(ask))) {
            return;
        }
        await new Promise<void>((resolve) => {
            router.post(action, values as unknown as VisitData, {
                preserveScroll: true,
                preserveState: 'errors',
                onStart: () => setPending(true),
                onError: (errors) => applyServerErrors(form.setError, errors),
                onSuccess: () => close(false),
                onFinish: () => {
                    setPending(false);
                    resolve();
                },
            });
        });
    });

    return (
        <>
            <Dialog open={open} onOpenChange={close}>
                <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>{title}</DialogTitle>
                        {description ? (
                            <DialogDescription>{description}</DialogDescription>
                        ) : (
                            <DialogDescription className="sr-only">{title}</DialogDescription>
                        )}
                    </DialogHeader>
                    <Form {...form}>
                        <form noValidate onSubmit={submit} aria-busy={pending || undefined} className="grid gap-5">
                            {children}
                            <DialogFooter>
                                <Button type="button" variant="outline" onClick={() => close(false)}>
                                    {t('PendaftarForm.changes.cancel')}
                                </Button>
                                <Button
                                    type="submit"
                                    variant={tone === 'destructive' ? 'destructive' : 'default'}
                                    disabled={pending}
                                    aria-busy={pending || undefined}
                                >
                                    {pending && <Icon name="loading" className="animate-spin" />}
                                    {submitLabel}
                                </Button>
                            </DialogFooter>
                        </form>
                    </Form>
                </DialogContent>
            </Dialog>
            {dialog}
        </>
    );
}
