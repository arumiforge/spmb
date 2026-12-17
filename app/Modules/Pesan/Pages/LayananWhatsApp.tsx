import { router, usePage } from '@inertiajs/react';
import { useId, useState, type FormEvent, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { SettingsSection, SettingsSections } from '@/components/admin/SettingsSection';
import {
    InputField,
    RadioGroupField,
    SpmbForm,
    StatusBadge,
    SubmitButton,
    useConfirm,
    useSpmbForm,
} from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { LIMIT_KEYS, NONE, providerSchema, providerValues, type ProviderInput } from './pengaturan/provider-schema';
import type { LayananWhatsAppProps, ProviderStatus } from './pengaturan/types';

const statusTone = { none: 'neutral', fake: 'warning', fonnte: 'success', fonnte_no_token: 'danger' } as const;

const limitLabels = {
    batchSize: ['fieldBatchSize', 'batchSizeHelp'],
    pauseSeconds: ['fieldPause', 'pauseHelp'],
    maxAttempts: ['fieldAttempts', 'attemptsHelp'],
} as const;

/**
 * Pengaturan → Layanan WhatsApp (/admin/pengaturan/layanan-whatsapp, Super Admin, D-157): the current state,
 * the provider (none / uji coba / Fonnte) with the Fonnte token and device number, the send pace, the webhook
 * address to paste into Fonnte (copy, make a new one) and a test message. The saved token never reaches this
 * page: only its last 4 characters; an empty token field keeps it.
 */
export default function LayananWhatsApp() {
    const { status, device, tokenSaved, tokenHint, hasKey, values, limits, webhookUrl, testResult, links, errors } =
        usePage<LayananWhatsAppProps>().props;
    const t = useT();
    const id = useId();
    const { confirm, dialog } = useConfirm();
    const form = useSpmbForm({ schema: providerSchema(t, limits, tokenSaved), defaultValues: providerValues(values) });
    const driver = form.watch('driver');
    const [copied, setCopied] = useState(false);
    const [phone, setPhone] = useState('');
    const [sending, setSending] = useState(false);

    const stateText: Record<ProviderStatus, string> = {
        none: t('PesanPengaturan.provider.stateNone'),
        fake: t('PesanPengaturan.provider.stateFake'),
        fonnte: t('PesanPengaturan.provider.stateFonnte', [device === '' ? '-' : `+${device}`]),
        fonnte_no_token: t('PesanPengaturan.provider.stateNoToken'),
    };
    const badge = {
        none: 'badgeOff',
        fake: 'badgeFake',
        fonnte: 'badgeConnected',
        fonnte_no_token: 'badgeOff',
    }[status];

    const ask = async (url: string, title: string, confirmLabel: string) => {
        if (
            await confirm({
                title,
                confirmLabel,
                cancelLabel: t('PesanPengaturan.templates.cancel'),
                tone: 'destructive',
            })
        ) {
            router.post(url, {}, { preserveScroll: true });
        }
    };

    const copy = async () => {
        if (!webhookUrl) return;
        try {
            await navigator.clipboard?.writeText(webhookUrl);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 2500);
        } catch {
            setCopied(false);
        }
    };

    const sendTest = (event: FormEvent) => {
        event.preventDefault();
        setSending(true);
        router.post(
            links.test,
            { phone },
            { preserveScroll: true, preserveState: 'errors', onFinish: () => setSending(false) },
        );
    };

    return (
        <div className="flex flex-col gap-6">
            {!hasKey && <Notice tone="error">{t('PesanPengaturan.provider.noEncryptionKey')}</Notice>}

            <Card>
                <CardContent className="flex flex-col gap-3 sm:flex-row sm:items-start">
                    <Icon name="whatsapp" className="size-6 text-primary" />
                    <div className="min-w-0 flex-1">
                        <h2 className="flex flex-wrap items-center gap-2 font-semibold">
                            {t('PesanPengaturan.provider.stateTitle')}
                            <StatusBadge
                                group="pesanLayanan"
                                status={status}
                                label={t(`PesanPengaturan.provider.${badge}`)}
                                tone={statusTone[status]}
                            />
                        </h2>
                        <p className="mt-1 text-sm" data-testid="provider-state">
                            {stateText[status]}
                        </p>
                        {(status === 'none' || status === 'fonnte_no_token') && (
                            <p className="mt-1 text-sm text-muted-foreground">{t('PesanStatus.noProvider.text')}</p>
                        )}
                    </div>
                </CardContent>
            </Card>

            <SettingsSections
                rail={[
                    { id: 'layanan', label: t('PesanPengaturan.provider.sectionDriver') },
                    { id: 'kecepatan', label: t('PesanPengaturan.provider.sectionSending') },
                    { id: 'webhook', label: t('PesanPengaturan.provider.sectionWebhook') },
                    { id: 'pesan-uji', label: t('PesanPengaturan.provider.sectionTest') },
                ]}
            >
                <SpmbForm
                    form={form}
                    action={links.action}
                    transform={(data: ProviderInput) => ({ ...data, driver: data.driver === NONE ? '' : data.driver })}
                    className="flex flex-col divide-y"
                    data-testid="provider-form"
                >
                    <SettingsSection
                        id="layanan"
                        title={t('PesanPengaturan.provider.sectionDriver')}
                        description={t('PesanPengaturan.provider.sectionDriverHelp')}
                    >
                        <RadioGroupField<ProviderInput>
                            name="driver"
                            label={t('PesanPengaturan.provider.fieldDriver')}
                            options={[
                                {
                                    value: NONE,
                                    label: t('PesanPengaturan.provider.driverNone'),
                                    description: t('PesanPengaturan.provider.driverNoneHelp'),
                                },
                                {
                                    value: 'fake',
                                    label: t('PesanPengaturan.provider.driverFake'),
                                    description: t('PesanPengaturan.provider.driverFakeHelp'),
                                },
                                {
                                    value: 'fonnte',
                                    label: t('PesanPengaturan.provider.driverFonnte'),
                                    description: t('PesanPengaturan.provider.driverFonnteHelp'),
                                },
                            ]}
                        />
                        {driver === 'fonnte' && (
                            <div className="grid gap-5 md:grid-cols-2">
                                <div className="flex min-w-0 flex-col gap-2">
                                    <InputField<ProviderInput>
                                        name="token"
                                        type="password"
                                        label={t('PesanPengaturan.provider.fieldToken')}
                                        description={
                                            tokenSaved
                                                ? t('PesanPengaturan.provider.tokenHelpKeep', [`••••${tokenHint}`])
                                                : t('PesanPengaturan.provider.tokenHelpNew')
                                        }
                                        autoComplete="new-password"
                                        required={!tokenSaved}
                                    />
                                    {tokenSaved && (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            className="h-11 self-start text-destructive sm:h-8"
                                            onClick={() =>
                                                void ask(
                                                    links.removeToken,
                                                    t('PesanPengaturan.provider.tokenRemoveConfirm'),
                                                    t('PesanPengaturan.provider.tokenRemove'),
                                                )
                                            }
                                        >
                                            <Icon name="delete-02" />
                                            {t('PesanPengaturan.provider.tokenRemove')}
                                        </Button>
                                    )}
                                </div>
                                <InputField<ProviderInput>
                                    name="device"
                                    type="tel"
                                    inputMode="tel"
                                    label={t('PesanPengaturan.provider.fieldDevice')}
                                    description={t('PesanPengaturan.provider.deviceHelp')}
                                    autoComplete="off"
                                    required
                                />
                            </div>
                        )}
                    </SettingsSection>
                    <SettingsSection
                        id="kecepatan"
                        title={t('PesanPengaturan.provider.sectionSending')}
                        description={t('PesanPengaturan.provider.sectionSendingHelp')}
                    >
                        <div className="grid gap-5 md:grid-cols-3">
                            {LIMIT_KEYS.map((key) => (
                                <InputField<ProviderInput>
                                    key={key}
                                    name={key}
                                    inputMode="numeric"
                                    label={t(`PesanPengaturan.provider.${limitLabels[key][0]}`)}
                                    description={t(`PesanPengaturan.provider.${limitLabels[key][1]}`, [
                                        limits[key].min,
                                        limits[key].max,
                                    ])}
                                    required
                                />
                            ))}
                        </div>
                        <div className="flex flex-col gap-2 sm:flex-row">
                            <SubmitButton className="h-11 sm:h-9" data-testid="provider-save">
                                <Icon name="floppy-disk" />
                                {t('PesanPengaturan.provider.save')}
                            </SubmitButton>
                        </div>
                    </SettingsSection>
                </SpmbForm>

                <SettingsSection
                    id="webhook"
                    title={t('PesanPengaturan.provider.sectionWebhook')}
                    description={t('PesanPengaturan.provider.sectionWebhookHelp')}
                >
                    {webhookUrl ? (
                        <div className="flex flex-col gap-3">
                            <Label htmlFor={`${id}-webhook`} className="sr-only">
                                {t('PesanPengaturan.provider.sectionWebhook')}
                            </Label>
                            <Input
                                id={`${id}-webhook`}
                                value={webhookUrl}
                                readOnly
                                dir="ltr"
                                className="h-11 font-mono text-xs sm:h-9"
                                onFocus={(event) => event.currentTarget.select()}
                            />
                            <div className="flex flex-col gap-2 sm:flex-row">
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="h-11 sm:h-9"
                                    onClick={() => void copy()}
                                >
                                    <Icon name={copied ? 'tick-02' : 'copy-01'} />
                                    {copied
                                        ? t('PesanPengaturan.provider.webhookCopied')
                                        : t('PesanPengaturan.provider.webhookCopy')}
                                </Button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    className="h-11 sm:h-9"
                                    onClick={() =>
                                        void ask(
                                            links.rotate,
                                            t('PesanPengaturan.provider.webhookRotateConfirm'),
                                            t('PesanPengaturan.provider.webhookRotate'),
                                        )
                                    }
                                >
                                    <Icon name="refresh" />
                                    {t('PesanPengaturan.provider.webhookRotate')}
                                </Button>
                            </div>
                        </div>
                    ) : (
                        <p className="text-sm text-muted-foreground">{t('PesanPengaturan.provider.webhookEmpty')}</p>
                    )}
                </SettingsSection>

                <SettingsSection
                    id="pesan-uji"
                    title={t('PesanPengaturan.provider.sectionTest')}
                    description={t('PesanPengaturan.provider.sectionTestHelp')}
                >
                    <form onSubmit={sendTest} noValidate className="flex flex-col gap-3" data-testid="provider-test">
                        <div className="flex flex-col gap-2">
                            <Label htmlFor={`${id}-phone`}>{t('PesanPengaturan.provider.fieldTestPhone')}</Label>
                            <Input
                                id={`${id}-phone`}
                                type="tel"
                                inputMode="tel"
                                autoComplete="tel"
                                value={phone}
                                onChange={(event) => setPhone(event.target.value)}
                                aria-invalid={errors?.phone ? true : undefined}
                                className="h-11 sm:h-9 md:max-w-sm"
                                dir="ltr"
                            />
                            {errors?.phone && (
                                <p role="alert" className="text-sm text-destructive">
                                    {errors.phone}
                                </p>
                            )}
                        </div>
                        <Button
                            type="submit"
                            className="h-11 self-start sm:h-9"
                            disabled={sending || phone.trim() === ''}
                        >
                            <Icon
                                name={sending ? 'loading' : 'whatsapp'}
                                className={sending ? 'animate-spin' : undefined}
                            />
                            {t('PesanPengaturan.provider.testSend')}
                        </Button>
                        {testResult && (
                            <Notice tone={testResult.ok ? 'success' : 'error'}>
                                <span className="break-words">{testResult.text}</span>
                            </Notice>
                        )}
                    </form>
                </SettingsSection>
            </SettingsSections>
            {dialog}
        </div>
    );
}

LayananWhatsApp.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
