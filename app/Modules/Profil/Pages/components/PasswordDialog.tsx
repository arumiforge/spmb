import { useForm } from '@inertiajs/react';
import { useState, type FormEvent, type ReactElement } from 'react';

import { FieldError, PasswordInput } from '@/components/admin/PasswordInput';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { useT } from '@/lib/i18n';

/**
 * A step that needs the account's password again (new recovery codes, turning two-step verification off). The
 * server checks the password and answers with a `password` error when it is wrong; the dialog stays open then.
 */
export function PasswordDialog({
    id,
    trigger,
    title,
    text,
    confirmLabel,
    action,
    method,
    destructive = false,
}: {
    id: string;
    trigger: ReactElement;
    title: string;
    text: string;
    confirmLabel: string;
    action: string;
    method: 'post' | 'delete';
    destructive?: boolean;
}) {
    const t = useT();
    const [open, setOpen] = useState(false);
    const form = useForm({ password: '' });
    const errorId = `${id}-error`;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(method, action, {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
            onFinish: () => form.reset('password'),
        });
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);
                if (!next) {
                    form.reset();
                    form.clearErrors();
                }
            }}
        >
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent>
                <form onSubmit={submit} className="flex flex-col gap-4">
                    <DialogHeader>
                        <DialogTitle>{title}</DialogTitle>
                        <DialogDescription>{text}</DialogDescription>
                    </DialogHeader>
                    <div className="flex flex-col gap-2">
                        <Label htmlFor={id}>{t('Profil.confirmPasswordLabel')}</Label>
                        <PasswordInput
                            id={id}
                            name="password"
                            autoComplete="current-password"
                            required
                            value={form.data.password}
                            onChange={(event) => form.setData('password', event.target.value)}
                            aria-invalid={form.errors.password ? true : undefined}
                            aria-describedby={form.errors.password ? errorId : undefined}
                            showLabel={t('Profil.showPassword')}
                            hideLabel={t('Profil.hidePassword')}
                        />
                        <FieldError id={errorId} message={form.errors.password} />
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => setOpen(false)}>
                            {t('Profil.cancel')}
                        </Button>
                        <Button
                            type="submit"
                            variant={destructive ? 'destructive' : 'default'}
                            disabled={form.processing}
                        >
                            {confirmLabel}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
