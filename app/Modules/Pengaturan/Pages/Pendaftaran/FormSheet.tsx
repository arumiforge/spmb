import type { ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { useT } from '@/lib/i18n';

export interface FormSheetProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: ReactNode;
    description?: ReactNode;
    /** The `id` of the SpmbForm inside; the save button submits it from the footer. */
    formId: string;
    processing?: boolean;
    children: ReactNode;
}

/**
 * Side panel for adding or changing one row. A successful save reloads the page without kept state, which
 * closes the panel; a failed one keeps it open with the messages on the fields.
 */
export function FormSheet({ open, onOpenChange, title, description, formId, processing, children }: FormSheetProps) {
    const t = useT();

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent className="w-full gap-0 sm:max-w-lg" closeLabel={t('PengaturanPendaftaran.common.cancel')}>
                <SheetHeader className="border-b pe-12">
                    <SheetTitle>{title}</SheetTitle>
                    {description && <SheetDescription>{description}</SheetDescription>}
                </SheetHeader>
                <div className="min-h-0 flex-1 overflow-y-auto p-4">{children}</div>
                <SheetFooter className="flex-row justify-end border-t">
                    <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                        {t('PengaturanPendaftaran.common.cancel')}
                    </Button>
                    <Button type="submit" form={formId} disabled={processing}>
                        {t('PengaturanPendaftaran.common.save')}
                    </Button>
                </SheetFooter>
            </SheetContent>
        </Sheet>
    );
}
