import { usePage } from '@inertiajs/react';
import { useRef, type ReactNode } from 'react';
import { toast } from 'sonner';

import { Notice } from '@/components/admin/Notice';
import { InputField, SpmbForm, useConfirm, useSpmbForm, useSpmbFormStatus } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

import { codeSchema, passwordSchema, plainKey } from './profil-text';

type DuaLangkahProps = PageProps<{
    enabled: boolean;
    required: boolean;
    remaining: number;
    total: number;
    secret: string | null;
    qr: string | null;
    links: { enable: string; disable: string; regenerate: string };
}>;

/** Verifikasi Dua Langkah: set up with QR code and code check, or status, new backup codes and switching off. */
export default function DuaLangkah() {
    const { enabled } = usePage<DuaLangkahProps>().props;

    return enabled ? <Enabled /> : <Setup />;
}

function Setup() {
    const { secret, qr, required, links } = usePage<DuaLangkahProps>().props;
    const t = useT();
    const form = useSpmbForm({ schema: codeSchema(t('Profil.codeFormat')), defaultValues: { code: '' } });

    const copy = async () => {
        await navigator.clipboard?.writeText(plainKey(secret ?? ''));
        toast.success(t('Profil.keyCopied'));
    };

    return (
        <div className="flex flex-col gap-4">
            {required && <Notice tone="info">{t('Akun.tfCannotDisable')}</Notice>}
            <Card>
                <CardHeader>
                    <CardTitle>{t('Profil.stepsTitle')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <ol className="flex flex-col gap-6">
                        <Step number={1}>
                            <p className="text-sm">{t('Akun.tfStep1')}</p>
                        </Step>
                        <Step number={2}>
                            <p className="text-sm">{t('Akun.tfStep2')}</p>
                            <div className="mt-4 flex flex-col items-start gap-5 sm:flex-row">
                                {qr && (
                                    <img
                                        src={qr}
                                        alt={t('Akun.tfQrAlt')}
                                        width={200}
                                        height={200}
                                        className="size-48 shrink-0 rounded-md border bg-white p-2"
                                    />
                                )}
                                <div className="min-w-0">
                                    <p className="text-sm text-muted-foreground">{t('Akun.tfManualKey')}</p>
                                    <p
                                        id="manual-key"
                                        className="mt-2 rounded-md bg-muted px-3 py-2 font-mono text-base tracking-wider break-all"
                                    >
                                        {secret}
                                    </p>
                                    <Button type="button" variant="ghost" size="sm" className="mt-2" onClick={copy}>
                                        <Icon name="copy-01" />
                                        {t('Profil.copyKey')}
                                    </Button>
                                </div>
                            </div>
                        </Step>
                        <Step number={3}>
                            <SpmbForm
                                form={form}
                                action={links.enable}
                                visitOptions={{ forceFormData: true }}
                                className="flex flex-col gap-4"
                            >
                                <p className="text-sm">{t('Akun.tfStep3')}</p>
                                <div className="max-w-xs">
                                    <InputField
                                        name="code"
                                        label={t('Akun.tfConfirmCode')}
                                        placeholder="123456"
                                        inputMode="numeric"
                                        autoComplete="one-time-code"
                                        required
                                    />
                                </div>
                                <div>
                                    <PendingButton icon="security-check">{t('Akun.tfEnable')}</PendingButton>
                                </div>
                            </SpmbForm>
                        </Step>
                    </ol>
                </CardContent>
            </Card>
        </div>
    );
}

function Step({ number, children }: { number: number; children: ReactNode }) {
    return (
        <li className="flex gap-4">
            <span
                aria-hidden="true"
                className="flex size-8 shrink-0 items-center justify-center rounded-full border font-semibold"
            >
                {number}
            </span>
            <div className="min-w-0 flex-1 pt-1">{children}</div>
        </li>
    );
}

function Enabled() {
    const { required, remaining, total, links } = usePage<DuaLangkahProps>().props;
    const t = useT();

    return (
        <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <Card className="lg:col-span-2">
                <CardContent className="flex items-start gap-4">
                    <Icon
                        name="square-lock-check-02"
                        className="size-7 shrink-0 text-emerald-700 dark:text-emerald-400"
                    />
                    <div>
                        <h2 className="text-lg font-semibold">{t('Akun.tfStatusOn')}</h2>
                        <p className="mt-1 text-sm text-muted-foreground">{t('Akun.tfStatusOnText')}</p>
                        <p className="mt-2 text-sm">{t('Akun.tfRecoveryLeft', [remaining, total])}</p>
                    </div>
                </CardContent>
            </Card>

            <PasswordAction
                name="regen_password"
                action={links.regenerate}
                title={t('Akun.tfNewCodesTitle')}
                text={t('Akun.tfNewCodesText')}
                button={t('Akun.tfNewCodes')}
                confirmTitle={t('Profil.regenConfirmTitle')}
                confirmText={t('Profil.regenConfirmText')}
                tone="default"
            />

            {required ? (
                <Card>
                    <CardContent>
                        <p className="text-sm text-muted-foreground">{t('Akun.tfCannotDisable')}</p>
                    </CardContent>
                </Card>
            ) : (
                <PasswordAction
                    name="disable_password"
                    action={links.disable}
                    title={t('Akun.tfDisableTitle')}
                    text={t('Akun.tfDisableText')}
                    button={t('Akun.tfDisable')}
                    confirmTitle={t('Akun.tfDisableConfirm')}
                    confirmText={t('Profil.disableConfirmText')}
                    tone="destructive"
                />
            )}
        </div>
    );
}

/**
 * A card with a password field whose action is confirmed first. The field is named after the server's error
 * key (`regen_password`, `disable_password`); the value is sent as `password`.
 */
function PasswordAction({
    name,
    action,
    title,
    text,
    button,
    confirmTitle,
    confirmText,
    tone,
}: {
    name: 'regen_password' | 'disable_password';
    action: string;
    title: string;
    text: string;
    button: string;
    confirmTitle: string;
    confirmText: string;
    tone: 'default' | 'destructive';
}) {
    const t = useT();
    const form = useSpmbForm({
        schema: passwordSchema(name),
        defaultValues: { [name]: '' } as Record<typeof name, string>,
    });
    const formRef = useRef<HTMLFormElement>(null);
    const { confirm, dialog } = useConfirm();

    const ask = async () => {
        if (!(await form.trigger())) {
            return;
        }
        if (await confirm({ title: confirmTitle, description: confirmText, confirmLabel: button, tone })) {
            formRef.current?.requestSubmit();
        }
    };

    return (
        <Card className={tone === 'destructive' ? 'border-destructive/40' : undefined}>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
                <CardDescription>{text}</CardDescription>
            </CardHeader>
            <CardContent>
                <SpmbForm
                    ref={formRef}
                    form={form}
                    action={action}
                    visitOptions={{ forceFormData: true }}
                    transform={(values) => ({ password: (values as Record<string, string>)[name] })}
                    onSuccess={() => form.reset()}
                    className="flex flex-col gap-4"
                >
                    <InputField
                        name={name}
                        label={t('Akun.password')}
                        type="password"
                        autoComplete="current-password"
                        required
                    />
                    <div>
                        <PendingButton
                            type="button"
                            onClick={ask}
                            variant={tone === 'destructive' ? 'destructive' : 'outline'}
                        >
                            {button}
                        </PendingButton>
                    </div>
                    {dialog}
                </SpmbForm>
            </CardContent>
        </Card>
    );
}

function PendingButton({
    children,
    icon,
    type = 'submit',
    onClick,
    variant,
}: {
    children: ReactNode;
    icon?: 'security-check';
    type?: 'submit' | 'button';
    onClick?: () => void;
    variant?: 'outline' | 'destructive';
}) {
    const { processing } = useSpmbFormStatus();

    return (
        <Button
            type={type}
            onClick={onClick}
            variant={variant}
            disabled={processing}
            aria-busy={processing || undefined}
        >
            {processing ? <Icon name="loading" className="animate-spin" /> : icon && <Icon name={icon} />}
            {children}
        </Button>
    );
}

DuaLangkah.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
