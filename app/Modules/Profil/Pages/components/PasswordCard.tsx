import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { FieldError, PasswordInput } from '@/components/admin/PasswordInput';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { useT } from '@/lib/i18n';

type Field = 'current_password' | 'password' | 'password_confirmation';

/** Change the own password; the current one is required (anchor `#kata-sandi`, the account menu links here). */
export function PasswordCard({ action }: { action: string }) {
    const t = useT();
    const form = useForm<Record<Field, string>>({ current_password: '', password: '', password_confirmation: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(action, {
            preserveScroll: true,
            onFinish: () => form.reset(),
        });
    };

    const field = (name: Field, id: string, label: string, autoComplete: string) => (
        <div className="flex flex-col gap-2">
            <Label htmlFor={id}>{label}</Label>
            <PasswordInput
                id={id}
                name={name}
                autoComplete={autoComplete}
                required
                value={form.data[name]}
                onChange={(event) => form.setData(name, event.target.value)}
                aria-invalid={form.errors[name] ? true : undefined}
                aria-describedby={form.errors[name] ? `${id}-error` : undefined}
                showLabel={t('Profil.showPassword')}
                hideLabel={t('Profil.hidePassword')}
            />
            <FieldError id={`${id}-error`} message={form.errors[name]} />
        </div>
    );

    return (
        <Card id="kata-sandi" data-slot="profil-password" className="scroll-mt-20">
            <CardHeader>
                <CardTitle>{t('Profil.passwordTitle')}</CardTitle>
                <CardDescription>{t('Profil.passwordIntro')}</CardDescription>
            </CardHeader>
            <CardContent>
                <form onSubmit={submit} className="flex flex-col gap-4 sm:max-w-md">
                    {field(
                        'current_password',
                        'profil-current-password',
                        t('Profil.currentPassword'),
                        'current-password',
                    )}
                    {field('password', 'profil-new-password', t('Profil.newPassword'), 'new-password')}
                    {field(
                        'password_confirmation',
                        'profil-confirm-password',
                        t('Profil.confirmPassword'),
                        'new-password',
                    )}
                    <div>
                        <Button type="submit" disabled={form.processing}>
                            {t('Profil.savePassword')}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    );
}
