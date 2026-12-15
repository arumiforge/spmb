import { useId, useState, type FormEvent, type ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Icon, type IconName } from '@/icons/Icon';

import { FormDialog } from '../jadwal/FormDialog';

export interface TextDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: ReactNode;
    description?: ReactNode;
    /** Shown above the field (e.g. a warning that a published score disappears). */
    notice?: ReactNode;
    label: string;
    help: string;
    initial?: string;
    /** Smallest length after trimming (0 = may be empty). */
    minLength?: number;
    maxLength: number;
    /** Message for a text shorter than minLength. */
    tooShort?: string;
    tooLong: string;
    submitLabel: string;
    submitIcon: IconName;
    cancelLabel: string;
    tone?: 'default' | 'destructive';
    /** Error from the server for this field. */
    error?: string | null;
    busy: boolean;
    onSubmit: (text: string) => void;
}

/**
 * A dialog with one text area: the reason of "Buka lagi" (required) and the committee note (may be empty).
 * Checks the length in the browser; the server checks it again and its error shows under the field.
 */
export function TextDialog({
    open,
    onOpenChange,
    title,
    description,
    notice,
    label,
    help,
    initial = '',
    minLength = 0,
    maxLength,
    tooShort,
    tooLong,
    submitLabel,
    submitIcon,
    cancelLabel,
    tone = 'default',
    error,
    busy,
    onSubmit,
}: TextDialogProps) {
    const id = useId();
    const [text, setText] = useState(initial);
    const [local, setLocal] = useState<string | null>(null);
    const shown = local ?? error ?? null;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const value = text.trim();
        if (value.length < minLength) {
            setLocal(tooShort ?? tooLong);
            return;
        }
        if (value.length > maxLength) {
            setLocal(tooLong);
            return;
        }
        setLocal(null);
        onSubmit(value);
    };

    return (
        <FormDialog open={open} onOpenChange={onOpenChange} title={title} description={description}>
            <form className="flex flex-col gap-4" onSubmit={submit} noValidate>
                {notice}
                <div className="flex flex-col gap-2">
                    <Label htmlFor={id}>{label}</Label>
                    <Textarea
                        id={id}
                        value={text}
                        rows={3}
                        maxLength={maxLength + 50}
                        aria-invalid={shown ? true : undefined}
                        aria-describedby={`${id}-help${shown ? ` ${id}-error` : ''}`}
                        onChange={(event) => setText(event.target.value)}
                    />
                    <p id={`${id}-help`} className="text-sm text-muted-foreground">
                        {help}
                    </p>
                    {shown && (
                        <p id={`${id}-error`} role="alert" className="text-sm text-destructive">
                            {shown}
                        </p>
                    )}
                </div>
                <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Button type="button" variant="outline" onClick={() => onOpenChange(false)} disabled={busy}>
                        {cancelLabel}
                    </Button>
                    <Button type="submit" variant={tone === 'destructive' ? 'destructive' : 'default'} disabled={busy}>
                        <Icon name={busy ? 'loading' : submitIcon} className={busy ? 'animate-spin' : undefined} />
                        {submitLabel}
                    </Button>
                </div>
            </form>
        </FormDialog>
    );
}
