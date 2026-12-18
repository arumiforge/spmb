import { router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { FieldError } from '@/components/admin/PasswordInput';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout';
import { useT } from '@/lib/i18n';

export interface VerifikasiProps {
    isPlatform: boolean;
    urls: { submit: string; cancel: string };
}

/**
 * Second step after the password: the 6 digits from the authenticator app, or one recovery code. After five
 * wrong codes the server cancels the sign-in and sends the person back to the sign-in page (D-207).
 */
export default function Verifikasi({ urls }: VerifikasiProps) {
    const t = useT();
    const form = useForm({ code: '' });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post(urls.submit, { onFinish: () => form.reset('code') });
    }

    function cancel() {
        // Going back to the sign-in page drops the pending sign-in there.
        router.visit(urls.cancel);
    }

    const title = t('Akun.verifyTitle');

    return (
        <AuthLayout title={title}>
            <div className="flex flex-col gap-1.5">
                <h1 className="text-2xl font-semibold">{title}</h1>
                <p className="text-muted-foreground">{t('Akun.verifyIntro')}</p>
            </div>

            <form onSubmit={submit} className="flex flex-col gap-5" noValidate>
                <div className="flex flex-col gap-2">
                    <Label htmlFor="code">{t('Akun.verifyCode')}</Label>
                    <Input
                        id="code"
                        name="code"
                        autoComplete="one-time-code"
                        autoCapitalize="characters"
                        spellCheck={false}
                        required
                        autoFocus
                        className="text-lg tracking-widest"
                        placeholder={t('Akun.tfCodePlaceholder')}
                        value={form.data.code}
                        onChange={(event) => form.setData('code', event.target.value)}
                        aria-invalid={form.errors.code ? true : undefined}
                        aria-describedby={form.errors.code ? 'code-error code-help' : 'code-help'}
                    />
                    <FieldError id="code-error" message={form.errors.code} />
                    <p id="code-help" className="text-sm text-muted-foreground">
                        {t('Akun.verifyCodeHelp')}
                    </p>
                </div>

                <Button type="submit" size="lg" disabled={form.processing}>
                    {t('Akun.verifyButton')}
                </Button>
                <Button type="button" variant="ghost" onClick={cancel}>
                    {t('Akun.verifyCancel')}
                </Button>
            </form>
        </AuthLayout>
    );
}
