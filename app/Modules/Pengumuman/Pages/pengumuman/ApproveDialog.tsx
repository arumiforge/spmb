import { useId, useState, type FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

/**
 * "Setujui dan jadwalkan": the publish time (datetime-local, starting from the proposed time or now). Empty means
 * now; the server checks the value again and its error shows under the field.
 */
export function ApproveDialog({
    open,
    onOpenChange,
    title,
    initial,
    timezone,
    error,
    busy,
    onSubmit,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    initial: string;
    timezone: string;
    error?: string | null;
    busy: boolean;
    onSubmit: (publishAt: string) => void;
}) {
    const t = useT();
    const id = useId();
    const [value, setValue] = useState(initial);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        onSubmit(value);
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{t('Pengumuman.approveTitle', [title])}</DialogTitle>
                    <DialogDescription>{t('Pengumuman.approveText')}</DialogDescription>
                </DialogHeader>
                <form className="flex flex-col gap-4" onSubmit={submit} noValidate>
                    <div className="flex flex-col gap-2">
                        <Label htmlFor={id}>{t('Pengumuman.approveField')}</Label>
                        <Input
                            id={id}
                            type="datetime-local"
                            value={value}
                            aria-invalid={error ? true : undefined}
                            aria-describedby={`${id}-help${error ? ` ${id}-error` : ''}`}
                            onChange={(event) => setValue(event.target.value)}
                        />
                        <p id={`${id}-help`} className="text-sm text-muted-foreground">
                            {t('Pengumuman.approveHelp', [timezone])}
                        </p>
                        {error && (
                            <p id={`${id}-error`} role="alert" className="text-sm text-destructive">
                                {error}
                            </p>
                        )}
                    </div>
                    <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)} disabled={busy}>
                            {t('Pengumuman.cancel')}
                        </Button>
                        <Button type="submit" disabled={busy}>
                            <Icon
                                name={busy ? 'loading' : 'checkmark-badge-01'}
                                className={busy ? 'animate-spin' : undefined}
                            />
                            {t('Pengumuman.approveConfirm')}
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}
