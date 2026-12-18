import { useForm, usePage } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';

import { FieldError, PasswordInput } from '@/components/admin/PasswordInput';
import { Notice } from '@/components/admin/Notice';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import AuthLayout from '@/layouts/AuthLayout';
import { useT } from '@/lib/i18n';
import { PasskeyError, passkeysSupported, signInWithPasskey } from '@/lib/passkey';
import type { SharedProps } from '@/types';

export interface MasukProps {
    isPlatform: boolean;
    urls: { submit: string; passkeyOptions: string; passkeySignIn: string };
}

/**
 * Sign-in page of both hosts (D-206): one field for email or username, the password, and a passkey button.
 * Staff of a school sign in on the school's address; Platform Admins on the portal's address.
 */
export default function Masuk({ isPlatform, urls }: MasukProps) {
    const t = useT();
    const form = useForm({ login: '', password: '', remember: false });
    // Page errors too: a refusal can also arrive with a plain page load (a sign-in cancelled elsewhere).
    const errors: Partial<Record<'login' | 'password', string>> = {
        ...usePage<SharedProps>().props.errors,
        ...form.errors,
    };
    const [passkeyBusy, setPasskeyBusy] = useState(false);
    const [passkeyMessage, setPasskeyMessage] = useState<string | null>(null);

    function submit(event: FormEvent) {
        event.preventDefault();
        setPasskeyMessage(null);
        form.post(urls.submit, { onFinish: () => form.reset('password') });
    }

    async function passkey() {
        setPasskeyMessage(null);
        setPasskeyBusy(true);

        try {
            const next = await signInWithPasskey(
                { options: urls.passkeyOptions, signIn: urls.passkeySignIn },
                form.data.remember,
            );
            window.location.assign(next);
        } catch (error) {
            const kind = error instanceof PasskeyError ? error.kind : 'refused';
            const message = error instanceof PasskeyError && error.message !== '' ? error.message : null;
            setPasskeyMessage(
                kind === 'unsupported'
                    ? t('Akun.passkeyUnsupported')
                    : kind === 'cancelled'
                      ? t('Akun.passkeyCancelled')
                      : (message ?? t('Akun.passkeyFailed')),
            );
            setPasskeyBusy(false);
        }
    }

    const title = t(isPlatform ? 'Akun.loginTitlePlatform' : 'Akun.loginTitle');

    return (
        <AuthLayout title={title}>
            <div className="flex flex-col gap-1.5">
                <h1 className="text-2xl font-semibold">{title}</h1>
                <p className="text-muted-foreground">{t(isPlatform ? 'Akun.loginIntroPlatform' : 'Akun.loginIntro')}</p>
            </div>

            <form onSubmit={submit} className="flex flex-col gap-5" noValidate>
                <div className="flex flex-col gap-2">
                    <Label htmlFor="login">{t('Akun.loginField')}</Label>
                    <Input
                        id="login"
                        name="login"
                        autoComplete="username webauthn"
                        autoCapitalize="none"
                        spellCheck={false}
                        required
                        autoFocus
                        value={form.data.login}
                        onChange={(event) => form.setData('login', event.target.value)}
                        aria-invalid={errors.login ? true : undefined}
                        aria-describedby={errors.login ? 'login-error' : 'login-help'}
                    />
                    {errors.login ? (
                        <FieldError id="login-error" message={errors.login} />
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
                        name="password"
                        autoComplete="current-password"
                        required
                        value={form.data.password}
                        onChange={(event) => form.setData('password', event.target.value)}
                        showLabel={t('Akun.showPassword')}
                        hideLabel={t('Akun.hidePassword')}
                        aria-invalid={errors.password ? true : undefined}
                        aria-describedby={errors.password ? 'password-error' : undefined}
                    />
                    <FieldError id="password-error" message={errors.password} />
                </div>

                <div className="flex items-center gap-3">
                    <Checkbox
                        id="remember"
                        checked={form.data.remember}
                        onCheckedChange={(checked) => form.setData('remember', checked === true)}
                    />
                    <Label htmlFor="remember" className="font-normal">
                        {t('Akun.rememberMe')}
                    </Label>
                </div>

                <Button type="submit" size="lg" disabled={form.processing}>
                    {t('Akun.loginButton')}
                </Button>
            </form>

            <div className="flex items-center gap-3 text-sm text-muted-foreground">
                <span className="h-px flex-1 bg-border" />
                {t('Akun.loginOr')}
                <span className="h-px flex-1 bg-border" />
            </div>

            <div className="flex flex-col gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="lg"
                    onClick={passkey}
                    disabled={passkeyBusy || form.processing}
                >
                    <Icon name="square-lock-check-02" className="size-5" />
                    {passkeyBusy ? t('Akun.passkeyWaiting') : t('Akun.passkeyButton')}
                </Button>
                {passkeyMessage ? (
                    <Notice tone="error">{passkeyMessage}</Notice>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        {passkeysSupported() ? t('Akun.passkeyHelp') : t('Akun.passkeyUnsupported')}
                    </p>
                )}
            </div>

            <div className="flex flex-col gap-1 text-sm text-muted-foreground">
                <p>{t(isPlatform ? 'Akun.forgotPasswordPlatform' : 'Akun.forgotPassword')}</p>
                {!isPlatform && <p>{t('Akun.notStaff')}</p>}
            </div>
        </AuthLayout>
    );
}
