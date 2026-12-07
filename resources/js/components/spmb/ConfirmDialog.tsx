import { useState, type ReactElement, type ReactNode } from 'react';

import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';

import { useKitText } from './kit-text';

export interface ConfirmOptions {
    /** Name the thing: "Hapus jadwal tes Hari ke-2?" (spmb-copy). */
    title?: ReactNode;
    /** What happens next: "Peserta di jadwal ini akan menjadi belum terjadwal." */
    description?: ReactNode;
    confirmLabel?: ReactNode;
    cancelLabel?: ReactNode;
    /** `destructive` paints the confirm button red (delete, cancel, reset). */
    tone?: 'default' | 'destructive';
}

export interface ConfirmDialogProps extends ConfirmOptions {
    /**
     * Runs on confirm. Return a promise to keep the dialog open with a pending state until it settles;
     * it closes when the promise resolves and stays open with a message when it rejects. For an Inertia visit:
     * `() => new Promise((resolve, reject) => router.delete(url, { onSuccess: resolve, onError: reject }))`.
     */
    onConfirm: () => void | Promise<unknown>;
    /** Element that opens the dialog (rendered with asChild), e.g. a Button. Omit for a controlled dialog. */
    trigger?: ReactElement;
    open?: boolean;
    onOpenChange?: (open: boolean) => void;
}

/** Asks before an action that is hard to undo (AlertDialog: focus stays inside, Escape cancels). */
export function ConfirmDialog({
    title,
    description,
    confirmLabel,
    cancelLabel,
    tone = 'default',
    onConfirm,
    trigger,
    open: openProp,
    onOpenChange,
}: ConfirmDialogProps) {
    const k = useKitText();
    const [openState, setOpenState] = useState(false);
    const [pending, setPending] = useState(false);
    const [failed, setFailed] = useState(false);
    const open = openProp ?? openState;

    const setOpen = (next: boolean) => {
        if (pending) {
            return;
        }
        if (next) {
            setFailed(false);
        }
        setOpenState(next);
        onOpenChange?.(next);
    };

    const confirm = async () => {
        setPending(true);
        setFailed(false);
        try {
            await onConfirm();
            setPending(false);
            setOpenState(false);
            onOpenChange?.(false);
        } catch {
            setPending(false);
            setFailed(true);
        }
    };

    return (
        <AlertDialog open={open} onOpenChange={setOpen}>
            {trigger && <AlertDialogTrigger asChild>{trigger}</AlertDialogTrigger>}
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>{title ?? k('confirm.title')}</AlertDialogTitle>
                    {/* Radix warns without a description; keep an empty one for screen readers. */}
                    <AlertDialogDescription className={description ? undefined : 'sr-only'}>
                        {description ?? title ?? k('confirm.title')}
                    </AlertDialogDescription>
                </AlertDialogHeader>
                {failed && (
                    <p role="alert" className="flex items-start gap-2 text-sm text-destructive">
                        <Icon name="alert-circle" className="mt-0.5 size-4" />
                        {k('confirm.failed')}
                    </p>
                )}
                <AlertDialogFooter>
                    <AlertDialogCancel disabled={pending}>{cancelLabel ?? k('confirm.cancel')}</AlertDialogCancel>
                    <Button
                        type="button"
                        variant={tone === 'destructive' ? 'destructive' : 'default'}
                        disabled={pending}
                        aria-busy={pending || undefined}
                        onClick={confirm}
                    >
                        {pending && <Icon name="loading" className="animate-spin" />}
                        {confirmLabel ?? k('confirm.confirm')}
                    </Button>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
