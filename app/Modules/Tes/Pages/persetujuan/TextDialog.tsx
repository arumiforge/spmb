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
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

export interface TextDialogProps {
    title: string;
    description: string;
    /** Above the text field (the values to open again). */
    children?: ReactNode;
    label: string;
    help: string;
    initial?: string;
    min?: number;
    max: number;
    /** Shown when the text is shorter than `min` or longer than `max`. */
    lengthError: string;
    submitLabel: string;
    submitIcon: IconName;
    /** The server's error for this field. */
    error?: string;
    busy: boolean;
    onSubmit: (text: string) => void;
    onClose: () => void;
}

/** A dialog with one text field: the reason of "Buka lagi" and the committee's note. The server checks again. */
export function TextDialog(props: TextDialogProps) {
    const { title, description, children, label, help, min = 0, max, busy, onClose } = props;
    const t = useT();
    const id = useId();
    const [text, setText] = useState(props.initial ?? '');
    const [wrong, setWrong] = useState(false);
    const error = wrong ? props.lengthError : props.error;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const value = text.trim();
        const length = [...value].length;
        setWrong(length < min || length > max);
        if (length >= min && length <= max) props.onSubmit(value);
    };

    return (
        <Dialog open onOpenChange={(open) => !open && !busy && onClose()}>
            <DialogContent>
                <form className="flex min-w-0 flex-col gap-4" onSubmit={submit} noValidate>
                    <DialogHeader>
                        <DialogTitle className="wrap-anywhere">{title}</DialogTitle>
                        <DialogDescription>{description}</DialogDescription>
                    </DialogHeader>
                    {children}
                    <div className="flex flex-col gap-2">
                        <Label htmlFor={id}>{label}</Label>
                        <Textarea
                            id={id}
                            rows={3}
                            value={text}
                            onChange={(event) => setText(event.target.value)}
                            aria-invalid={error ? true : undefined}
                            aria-describedby={`${id}-help${error ? ` ${id}-error` : ''}`}
                        />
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
                            {t('NilaiPersetujuan.ui.cancel')}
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
