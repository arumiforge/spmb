import { useId, useState, type FormEvent, type ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { FormDialog } from './FormDialog';

export interface ReasonDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: ReactNode;
    /** What happens with the announcement (stays hidden on a live one, detached from a scheduled one). */
    notice?: ReactNode;
    minLength: number;
    maxLength: number;
    error?: string | null;
    busy: boolean;
    onSubmit: (reason: string) => void;
}

/** "Buka lagi": asks for the reason (kept in the audit log) before an approved result goes back to draft. */
export function ReasonDialog({
    open,
    onOpenChange,
    title,
    notice,
    minLength,
    maxLength,
    error,
    busy,
    onSubmit,
}: ReasonDialogProps) {
    const t = useT();
    const id = useId();
    const [text, setText] = useState('');
    const [local, setLocal] = useState<string | null>(null);
    const shown = local ?? error ?? null;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const value = text.trim();
        if (value.length < minLength) {
            setLocal(t('HasilSeleksi.reasonRequired'));
            return;
        }
        if (value.length > maxLength) {
            setLocal(t('HasilSeleksi.reasonTooLong', [maxLength]));
            return;
        }
        setLocal(null);
        onSubmit(value);
    };

    return (
        <FormDialog open={open} onOpenChange={onOpenChange} title={title} description={t('HasilSeleksi.reopenText')}>
            <form className="flex flex-col gap-4" onSubmit={submit} noValidate>
                {notice}
                <div className="flex flex-col gap-2">
                    <Label htmlFor={id}>{t('HasilSeleksi.reason')}</Label>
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
                        {t('HasilSeleksi.reasonHelp')}
                    </p>
                    {shown && (
                        <p id={`${id}-error`} role="alert" className="text-sm text-destructive">
                            {shown}
                        </p>
                    )}
                </div>
                <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Button type="button" variant="outline" onClick={() => onOpenChange(false)} disabled={busy}>
                        {t('HasilSeleksi.cancel')}
                    </Button>
                    <Button type="submit" variant="destructive" disabled={busy} data-testid="hasil-reopen-save">
                        <Icon
                            name={busy ? 'loading' : 'square-unlock-02'}
                            className={busy ? 'animate-spin' : undefined}
                        />
                        {t('HasilSeleksi.reopen')}
                    </Button>
                </div>
            </form>
        </FormDialog>
    );
}
