import type { ReactNode } from 'react';
import { useFormState } from 'react-hook-form';

import { SubmitButton, useSpmbFormStatus } from '@/components/spmb';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export interface SaveBarProps {
    /** Button text. Default "Simpan". */
    label?: ReactNode;
    className?: string;
}

/**
 * The save button of a settings form, kept in view at the bottom of the screen while the form scrolls, with a
 * note when there are unsaved changes. Place it as the last child of SpmbForm.
 */
export function SaveBar({ label, className }: SaveBarProps) {
    const t = useT();
    const { isDirty } = useFormState();
    const { processing } = useSpmbFormStatus();

    return (
        <div
            data-slot="save-bar"
            className={cn(
                'sticky bottom-0 z-10 -mx-1 flex flex-wrap items-center justify-end gap-3 rounded-t-lg border-t bg-background/95 px-1 py-3 backdrop-blur supports-[backdrop-filter]:bg-background/80',
                className,
            )}
        >
            <p aria-live="polite" className="me-auto text-sm text-muted-foreground">
                {isDirty && !processing ? t('Pengaturan.unsaved') : null}
            </p>
            <SubmitButton>{label ?? t('Pengaturan.save')}</SubmitButton>
        </div>
    );
}
