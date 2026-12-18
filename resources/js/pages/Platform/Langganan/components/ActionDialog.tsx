import type { ReactNode } from 'react';
import type { FieldValues, UseFormReturn } from 'react-hook-form';

import { SpmbForm, SubmitButton } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

export interface ActionDialogProps<TInput extends FieldValues, TOutput> {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    form: UseFormReturn<TInput, unknown, TOutput>;
    action: string;
    title: string;
    description: string;
    submitLabel: string;
    cancelLabel: string;
    destructive?: boolean;
    transform?: (values: TOutput) => Record<string, unknown>;
    children: ReactNode;
}

/**
 * A dialog with a small form (a subscription action and its reason): posts to `action`, shows the server's errors on
 * the fields and closes after a successful save.
 */
export function ActionDialog<TInput extends FieldValues, TOutput>({
    open,
    onOpenChange,
    form,
    action,
    title,
    description,
    submitLabel,
    cancelLabel,
    destructive = false,
    transform,
    children,
}: ActionDialogProps<TInput, TOutput>) {
    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (!next) form.reset();
                onOpenChange(next);
            }}
        >
            <DialogContent>
                <SpmbForm
                    form={form}
                    action={action}
                    transform={transform}
                    onSuccess={() => {
                        form.reset();
                        onOpenChange(false);
                    }}
                    className="flex flex-col gap-5"
                >
                    <DialogHeader>
                        <DialogTitle>{title}</DialogTitle>
                        <DialogDescription>{description}</DialogDescription>
                    </DialogHeader>
                    {children}
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button type="button" variant="outline">
                                {cancelLabel}
                            </Button>
                        </DialogClose>
                        <SubmitButton variant={destructive ? 'destructive' : 'default'}>{submitLabel}</SubmitButton>
                    </DialogFooter>
                </SpmbForm>
            </DialogContent>
        </Dialog>
    );
}
