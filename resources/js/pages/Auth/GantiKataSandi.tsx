import { router, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Notice } from '@/components/admin/Notice';
import { FieldError, PasswordInput } from '@/components/admin/PasswordInput';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

export interface GantiKataSandiProps {
    urls: { submit: string; logout: string };
}

/** Forced password change after a temporary password (set by an admin), before anything else opens. */
export default function GantiKataSandi({ urls }: GantiKataSandiProps) {
    const t = useT();
    const { auth } = usePage<SharedProps>().props;
    const form = useForm({ password: '', password_confirmation: '' });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post(urls.submit, { onError: () => form.reset() });
    }

    const title = t('Akun.passwordTitle');

    return (
        <AuthLayout title={title}>
            <div className="flex flex-col gap-1.5">
                <h1 className="text-2xl font-semibold">{title}</h1>
                <p className="text-muted-foreground">{t('Akun.passwordIntro')}</p>
            </div>

            <Notice tone="info">
                {t(auth.user?.isPlatform ? 'Akun.passwordForcedPlatform' : 'Akun.passwordForced')}
            </Notice>

            <form onSubmit={submit} className="flex flex-col gap-5" noValidate>
                <div className="flex flex-col gap-2">
                    <Label htmlFor="password">{t('Akun.newPassword')}</Label>
                    <PasswordInput
                        id="password"
                        name="password"
                        autoComplete="new-password"
                        required
                        autoFocus
                        value={form.data.password}
                        onChange={(event) => form.setData('password', event.target.value)}
                        showLabel={t('Akun.showPassword')}
                        hideLabel={t('Akun.hidePassword')}
                        aria-invalid={form.errors.password ? true : undefined}
                        aria-describedby={form.errors.password ? 'password-error' : undefined}
                    />
                    <FieldError id="password-error" message={form.errors.password} />
                </div>

                <div className="flex flex-col gap-2">
                    <Label htmlFor="password_confirmation">{t('Akun.confirmPassword')}</Label>
                    <PasswordInput
                        id="password_confirmation"
                        name="password_confirmation"
                        autoComplete="new-password"
                        required
                        value={form.data.password_confirmation}
                        onChange={(event) => form.setData('password_confirmation', event.target.value)}
                        showLabel={t('Akun.showPassword')}
                        hideLabel={t('Akun.hidePassword')}
                    />
                </div>

                <Button type="submit" size="lg" disabled={form.processing}>
                    {t('Akun.passwordSave')}
                </Button>
                <Button type="button" variant="ghost" onClick={() => router.post(urls.logout)}>
                    {t('Akun.signOut')}
                </Button>
            </form>
        </AuthLayout>
    );
}
