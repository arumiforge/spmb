import { router, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Notice } from '@/components/admin/Notice';
import { FieldError } from '@/components/admin/PasswordInput';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

export interface AturVerifikasiProps {
    /** Whether the account has to turn it on before anything else opens (its role, or every Platform Admin). */
    required: boolean;
    /** QR code as SVG markup, drawn on the server from the account's new secret. */
    qrSvg: string;
    /** The same secret in groups of four, for typing into the app by hand. */
    secret: string;
    urls: { submit: string; logout: string };
}

/** Turning on two-step verification: scan the QR code (or type the key), then confirm with one code. */
export default function AturVerifikasi({ required, qrSvg, secret, urls }: AturVerifikasiProps) {
    const t = useT();
    const { urls: shared } = usePage<SharedProps>().props;
    const form = useForm({ code: '' });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post(urls.submit, { onFinish: () => form.reset('code') });
    }

    const title = t('Akun.tfTitle');

    return (
        <AuthLayout title={title}>
            <div className="flex flex-col gap-1.5">
                <h1 className="text-2xl font-semibold">{title}</h1>
                <p className="text-muted-foreground">{t('Akun.tfIntro')}</p>
            </div>

            {required && <Notice tone="info">{t('Akun.tfRequired')}</Notice>}

            <ol className="flex list-decimal flex-col gap-3 ps-5 text-sm">
                <li>{t('Akun.tfStep1')}</li>
                <li>{t('Akun.tfStep2')}</li>
            </ol>

            <figure className="flex flex-col items-center gap-3">
                <div
                    role="img"
                    aria-label={t('Akun.tfQrAlt')}
                    className="size-48 rounded-lg border bg-white p-2 [&_svg]:size-full"
                    // Trusted markup: the QR code SVG drawn by the server for this account.
                    dangerouslySetInnerHTML={{ __html: qrSvg }}
                />
                <figcaption className="flex flex-col items-center gap-1 text-center text-sm text-muted-foreground">
                    {t('Akun.tfManualKey')}
                    <code
                        data-testid="two-factor-secret"
                        className="rounded bg-muted px-2 py-1 font-mono text-base text-foreground select-all"
                    >
                        {secret}
                    </code>
                </figcaption>
            </figure>

            <form onSubmit={submit} className="flex flex-col gap-5" noValidate>
                <div className="flex flex-col gap-2">
                    <p className="text-sm">{t('Akun.tfStep3')}</p>
                    <Label htmlFor="code">{t('Akun.tfConfirmCode')}</Label>
                    <Input
                        id="code"
                        name="code"
                        inputMode="numeric"
                        autoComplete="one-time-code"
                        maxLength={7}
                        required
                        className="text-lg tracking-widest"
                        placeholder={t('Akun.tfCodePlaceholder')}
                        value={form.data.code}
                        onChange={(event) => form.setData('code', event.target.value)}
                        aria-invalid={form.errors.code ? true : undefined}
                        aria-describedby={form.errors.code ? 'code-error code-help' : 'code-help'}
                    />
                    <FieldError id="code-error" message={form.errors.code} />
                    <p id="code-help" className="text-sm text-muted-foreground">
                        {t('Akun.tfCodeHelp')}
                    </p>
                </div>

                <Button type="submit" size="lg" disabled={form.processing}>
                    {t('Akun.tfEnable')}
                </Button>
                {required ? (
                    <Button type="button" variant="ghost" onClick={() => router.post(urls.logout)}>
                        {t('Akun.signOut')}
                    </Button>
                ) : (
                    <Button type="button" variant="ghost" asChild>
                        <a href={shared.dashboard}>{t('Akun.backToSite')}</a>
                    </Button>
                )}
            </form>
        </AuthLayout>
    );
}
