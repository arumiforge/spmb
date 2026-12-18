import { zodResolver } from '@hookform/resolvers/zod';
import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { z } from 'zod';

import { Notice } from '@/components/admin/Notice';
import { FieldError } from '@/components/admin/PasswordInput';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import AuthLayout from '@/layouts/AuthLayout';
import { useT } from '@/lib/i18n';
import type { Flash, PageProps } from '@/types';

type TwoFactorProps = PageProps<{ expired: boolean; action: string }>;

/**
 * Second sign-in step (D-006, D-016): the 6-digit code from the authenticator app or a backup code.
 * When the step has run out (no pending sign-in), only a way back to the sign-in page is shown.
 */
export default function TwoFactor() {
    const page = usePage<TwoFactorProps>();
    const { expired, action, errors: serverErrors, urls } = page.props;
    const flash = (page.flash ?? {}) as Flash;
    const t = useT();
    const [processing, setProcessing] = useState(false);

    const schema = z.object({ code: z.string().trim().min(1, t('Akun.verifyCodeRequired')).max(11) });
    const {
        register,
        handleSubmit,
        formState: { errors },
    } = useForm<{ code: string }>({ resolver: zodResolver(schema), defaultValues: { code: '' } });

    const onSubmit = (data: { code: string }) => {
        router.post(action, data, {
            forceFormData: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        });
    };

    const codeError = serverErrors.code ?? errors.code?.message;
    const message = typeof flash.error === 'string' ? flash.error : null;

    return (
        <AuthLayout title={t('Akun.verifyTitle')}>
            <div className="flex flex-col gap-2">
                <Icon name="security-check" className="size-10 text-primary" />
                <h1 className="text-2xl font-semibold tracking-tight">{t('Akun.verifyTitle')}</h1>
                {!expired && <p className="text-sm text-muted-foreground">{t('Akun.verifyIntro')}</p>}
            </div>

            {expired ? (
                <>
                    <Notice tone="warning">{t('Akun.verifyExpired')}</Notice>
                    <Button asChild size="lg">
                        <a href={urls.login}>{t('Akun.loginButton')}</a>
                    </Button>
                </>
            ) : (
                <>
                    {message && <Notice tone="error">{message}</Notice>}
                    <form className="flex flex-col gap-5" noValidate onSubmit={handleSubmit(onSubmit)}>
                        <div className="flex flex-col gap-2">
                            <Label htmlFor="code">{t('Akun.verifyCode')}</Label>
                            <Input
                                id="code"
                                autoFocus
                                autoComplete="one-time-code"
                                maxLength={11}
                                placeholder="123456"
                                className="h-12 text-center font-mono text-2xl tracking-[0.3em] md:text-2xl"
                                aria-invalid={codeError ? true : undefined}
                                aria-describedby={codeError ? 'code-error code-help' : 'code-help'}
                                {...register('code')}
                            />
                            <FieldError id="code-error" message={codeError} />
                            <p id="code-help" className="text-sm text-muted-foreground">
                                {t('Akun.verifyCodeHelp')}
                            </p>
                        </div>
                        <Button type="submit" size="lg" disabled={processing}>
                            {processing && <Icon name="loading" className="animate-spin" />}
                            {t('Akun.verifyButton')}
                        </Button>
                    </form>
                    <a href={urls.logout} className="text-center text-sm font-medium text-primary hover:underline">
                        {t('Akun.verifyCancel')}
                    </a>
                </>
            )}
        </AuthLayout>
    );
}
