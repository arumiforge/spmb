import { zodResolver } from '@hookform/resolvers/zod';
import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Controller, useForm } from 'react-hook-form';
import { z } from 'zod';

import { Notice } from '@/components/admin/Notice';
import { FieldError, PasswordInput } from '@/components/admin/PasswordInput';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import AuthLayout from '@/layouts/AuthLayout';
import { useT } from '@/lib/i18n';
import type { Flash, PageProps } from '@/types';

type LoginProps = PageProps<{
    action: string;
    allowRemember: boolean;
    old: { login: string; remember: boolean };
}>;

type LoginForm = { login: string; password: string; remember: boolean };

/**
 * Staff sign-in (D-080: email or username in one field). Browser checks with zod; Shield's answer comes
 * back as `errors` (per field) or the `error` flash and wins over the browser check.
 */
export default function Login() {
    const page = usePage<LoginProps>();
    const { action, allowRemember, old, errors: serverErrors, urls } = page.props;
    const flash = (page.flash ?? {}) as Flash;
    const t = useT();
    const [processing, setProcessing] = useState(false);

    const schema = z.object({
        login: z.string().trim().min(1, t('Akun.loginFieldRequired')).max(254),
        password: z.string().min(1, t('Akun.passwordRequired')),
        remember: z.boolean(),
    });

    const {
        register,
        handleSubmit,
        control,
        formState: { errors },
    } = useForm<LoginForm>({
        resolver: zodResolver(schema),
        defaultValues: { login: old.login, password: '', remember: old.remember },
    });

    const onSubmit = (data: LoginForm) => {
        router.post(action, data, {
            // CI4 reads form posts, not JSON bodies.
            forceFormData: true,
            preserveState: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        });
    };

    const loginError = serverErrors.login ?? serverErrors.email ?? serverErrors.username ?? errors.login?.message;
    const passwordError = serverErrors.password ?? errors.password?.message;
    const message = typeof flash.error === 'string' ? flash.error : null;
    const success = typeof flash.message === 'string' ? flash.message : null;

    return (
        <AuthLayout title={t('Akun.loginTitle')}>
            <div className="flex flex-col gap-1">
                <h1 className="text-2xl font-semibold tracking-tight">{t('Akun.loginTitle')}</h1>
                <p className="text-sm text-muted-foreground">{t('Akun.loginIntro')}</p>
            </div>

            {message && <Notice tone="error">{message}</Notice>}
            {success && <Notice tone="success">{success}</Notice>}

            <form className="flex flex-col gap-5" noValidate onSubmit={handleSubmit(onSubmit)}>
                <div className="flex flex-col gap-2">
                    <Label htmlFor="login">{t('Akun.loginField')}</Label>
                    <Input
                        id="login"
                        autoComplete="username"
                        autoCapitalize="none"
                        autoCorrect="off"
                        spellCheck={false}
                        autoFocus
                        placeholder={t('Akun.emailPlaceholder')}
                        aria-invalid={loginError ? true : undefined}
                        aria-describedby={loginError ? 'login-error' : 'login-help'}
                        {...register('login')}
                    />
                    {loginError ? (
                        <FieldError id="login-error" message={loginError} />
                    ) : (
                        <p id="login-help" className="text-sm text-muted-foreground">
                            {t('Akun.loginFieldHelp')}
                        </p>
                    )}
                </div>

                <div className="flex flex-col gap-2">
                    <Label htmlFor="password">{t('Akun.password')}</Label>
                    <PasswordInput
                        id="password"
                        autoComplete="current-password"
                        showLabel={t('Akun.showPassword')}
                        hideLabel={t('Akun.hidePassword')}
                        aria-invalid={passwordError ? true : undefined}
                        aria-describedby={passwordError ? 'password-error' : undefined}
                        {...register('password')}
                    />
                    <FieldError id="password-error" message={passwordError} />
                </div>

                {allowRemember && (
                    <div className="flex items-center gap-3">
                        <Controller
                            control={control}
                            name="remember"
                            render={({ field }) => (
                                <Checkbox
                                    id="remember"
                                    checked={field.value}
                                    onCheckedChange={(checked) => field.onChange(checked === true)}
                                />
                            )}
                        />
                        <Label htmlFor="remember" className="font-normal text-muted-foreground">
                            {t('Akun.rememberMe')}
                        </Label>
                    </div>
                )}

                <Button type="submit" size="lg" disabled={processing}>
                    {processing ? <Icon name="loading" className="animate-spin" /> : <Icon name="login-01" />}
                    {t('Akun.loginButton')}
                </Button>
                <p className="text-sm text-muted-foreground">{t('Akun.forgotPassword')}</p>
            </form>

            <p className="border-t pt-4 text-sm text-muted-foreground">
                {t('Akun.notStaff')}{' '}
                <a href={urls.home} className="font-medium text-primary hover:underline">
                    {t('Akun.backToSite')}
                </a>
            </p>
        </AuthLayout>
    );
}
