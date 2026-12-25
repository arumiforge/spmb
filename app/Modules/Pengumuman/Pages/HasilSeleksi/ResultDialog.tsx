import type { FormEvent, ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

export interface ResultDialogProps {
    title: string;
    description: string;
    children: ReactNode;
    submitLabel: string;
    submitIcon: IconName;
    /** Nothing to save: the button stays off. */
    disabled?: boolean;
    busy: boolean;
    onSubmit: () => void;
    onClose: () => void;
}

/** The frame of the dialogs of Hasil Seleksi: title, fields, and buttons that fill a phone's width. */
export function ResultDialog(props: ResultDialogProps) {
    const { title, description, children, busy, onClose } = props;
    const t = useT();

    const submit = (event: FormEvent) => {
        event.preventDefault();
        props.onSubmit();
    };

    return (
        <Dialog open onOpenChange={(open) => !open && !busy && onClose()}>
            <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto">
                <form className="flex min-w-0 flex-col gap-4" onSubmit={submit} noValidate>
                    <DialogHeader>
                        <DialogTitle className="wrap-anywhere">{title}</DialogTitle>
                        <DialogDescription>{description}</DialogDescription>
                    </DialogHeader>
                    {children}
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            className="h-11 sm:h-9"
                            disabled={busy}
                            onClick={onClose}
                        >
                            {t('HasilSeleksi.ui.cancel')}
                        </Button>
                        <Button type="submit" className="h-11 sm:h-9" disabled={busy || props.disabled}>
                            <Icon
                                name={busy ? 'loading' : props.submitIcon}
                                className={busy ? 'animate-spin' : undefined}
                            />
                            {props.submitLabel}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export function FieldError({ id, children }: { id: string; children?: string | undefined }) {
    return children ? (
        <p id={id} role="alert" className="text-sm text-destructive">
            {children}
        </p>
    ) : null;
}
