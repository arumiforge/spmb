import { useId, useState, type FormEvent, type ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

export interface StepDialogProps {
    title: string;
    description: ReactNode;
    /** `reason`: a text of `min` to `max` letters; `time`: a date and time in the school's time zone. */
    field: 'reason' | 'time';
    label: string;
    help: string;
    initial?: string;
    min?: number;
    max?: number;
    /** Shown when the field is empty or its length is wrong. */
    invalid: string;
    submitLabel: string;
    submitIcon: IconName;
    /** The server's error for this field. */
    error?: string;
    busy: boolean;
    onSubmit: (value: string) => void;
    onClose: () => void;
}

/** One step of an announcement with one field: the publish time, or the reason for taking it back. */
export function StepDialog(props: StepDialogProps) {
    const { title, description, field, label, help, min = 1, max = Infinity, busy, onClose } = props;
    const t = useT();
    const id = useId();
    const [value, setValue] = useState(props.initial ?? '');
    const [wrong, setWrong] = useState(false);
    const error = wrong ? props.invalid : props.error;
    const control = {
        id,
        value,
        'aria-invalid': error ? true : undefined,
        'aria-describedby': `${id}-help${error ? ` ${id}-error` : ''}`,
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const text = value.trim();
        const length = [...text].length;
        const valid = length >= min && length <= max;
        setWrong(!valid);
        if (valid) props.onSubmit(text);
    };

    return (
        <Dialog open onOpenChange={(open) => !open && !busy && onClose()}>
            <DialogContent>
                <form className="flex min-w-0 flex-col gap-4" onSubmit={submit} noValidate>
                    <DialogHeader>
                        <DialogTitle className="wrap-anywhere">{title}</DialogTitle>
                        <DialogDescription>{description}</DialogDescription>
                    </DialogHeader>
                    <div className="flex flex-col gap-2">
                        <Label htmlFor={id}>{label}</Label>
                        {field === 'time' ? (
                            <Input
                                {...control}
                                type="datetime-local"
                                onChange={(event) => setValue(event.target.value)}
                            />
                        ) : (
                            <Textarea {...control} rows={3} onChange={(event) => setValue(event.target.value)} />
                        )}
                        <p id={`${id}-help`} className="text-sm text-muted-foreground">
                            {help}
                        </p>
                        {error && (
                            <p id={`${id}-error`} role="alert" className="text-sm text-destructive">
                                {error}
                            </p>
                        )}
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            className="h-11 sm:h-9"
                            disabled={busy}
                            onClick={onClose}
                        >
                            {t('Pengumuman.cancel')}
                        </Button>
                        <Button type="submit" className="h-11 sm:h-9" disabled={busy}>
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
