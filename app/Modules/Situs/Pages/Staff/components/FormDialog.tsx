import type { ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useT } from '@/lib/i18n';

export interface FormDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: ReactNode;
    description?: ReactNode;
    /** The `id` of the SpmbForm inside; the save button submits it from the footer. */
    formId: string;
    saveLabel: string;
    processing?: boolean;
    children: ReactNode;
}

/** A form in a dialog: the title and the buttons stay in view while a long form scrolls between them. */
export function FormDialog({
    open,
    onOpenChange,
    title,
    description,
    formId,
    saveLabel,
    processing,
    children,
}: FormDialogProps) {
    const t = useT();
    const cancel = t('PengaturanPendaftaran.common.cancel');

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                className="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)_auto] gap-0 p-0 sm:max-w-2xl"
                closeLabel={cancel}
                {...(description ? {} : { 'aria-describedby': undefined })}
            >
                <DialogHeader className="border-b p-4 pe-12 text-start sm:p-6 sm:pe-12">
                    <DialogTitle className="leading-snug">{title}</DialogTitle>
                    {description && <DialogDescription>{description}</DialogDescription>}
                </DialogHeader>
                <div className="overflow-y-auto p-4 sm:p-6">{children}</div>
                <DialogFooter className="flex-row justify-end border-t p-4 sm:px-6">
                    <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                        {cancel}
                    </Button>
                    <Button type="submit" form={formId} disabled={processing}>
                        {saveLabel}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
