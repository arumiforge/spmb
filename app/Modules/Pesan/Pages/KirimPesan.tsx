import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { FallbackList } from './kirim/FallbackList';
import { PreviewStep } from './kirim/PreviewStep';
import { STEP_KEYS, draftParams, formatLocal, initialDraft, recipientsReady, sendPayload } from './kirim/query';
import { RecipientsStep } from './kirim/RecipientsStep';
import { SendStep, type When } from './kirim/SendStep';
import { Steps } from './kirim/Steps';
import { TemplateStep } from './kirim/TemplateStep';
import type { Draft, KirimPesanProps } from './kirim/types';

/** The step a server error belongs to, so the page opens where the user can fix it. */
function stepFor(errors: Record<string, string>): number {
    if (errors.templat) return 1;
    if (errors.penerima) return 2;
    if (errors.jadwal) return 4;

    return 1;
}

/**
 * Kirim Pesan (/admin/pesan, pesan.kirim; D-125, D-158): a four-step wizard. 1 a switched-on template, 2 the
 * recipients (filters or children picked one by one), 3 the count, the skipped children and one message as it
 * will read, 4 send now or at a set time, after a confirmation naming the count. Without a WhatsApp provider
 * step 3 lists every recipient with a "Buka WhatsApp" button instead (D-139). The address carries the choice
 * (`templat`, `filter[…]`, `pilih`), so the Pesan tab of a registration can link here with the child picked.
 */
export default function KirimPesan() {
    const { templates, filters, provider, selection, preview, fallback, found, schedule, token, links, errors } =
        usePage<KirimPesanProps>().props;
    const t = useT();
    const { confirm, dialog } = useConfirm();

    const [step, setStep] = useState(() => stepFor(errors ?? {}));
    const [draft, setDraft] = useState<Draft>(() => initialDraft(selection));
    const [when, setWhen] = useState<When>('sekarang');
    const [at, setAt] = useState(schedule.min);
    const [localError, setLocalError] = useState<Record<string, string>>({});
    const [loading, setLoading] = useState(false);
    const [sending, setSending] = useState(false);

    // A failed send comes back with new errors: open the step where they can be fixed.
    const [seenErrors, setSeenErrors] = useState(errors);
    if (errors !== seenErrors) {
        setSeenErrors(errors);
        if (errors && Object.keys(errors).length > 0) setStep(stepFor(errors));
    }

    const error = (key: string) => localError[key] ?? errors?.[key];
    const template = templates.find((item) => item.id === draft.templateId) ?? null;
    const canSend = provider.connected && preview !== null && preview.valid > 0;

    const change = (next: Draft) => {
        setDraft(next);
        setLocalError({});
    };

    const reload = (extra: Record<string, string | number>, only: string[], onSuccess?: () => void) => {
        setLoading(true);
        router.get(
            links.index,
            { ...draftParams(draft), ...extra },
            {
                only,
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onSuccess,
                onFinish: () => setLoading(false),
            },
        );
    };

    const next = () => {
        if (step === 1) {
            if (draft.templateId === null) return setLocalError({ templat: t('Pesan.templateNeeded') });
            setStep(2);
        } else if (step === 2) {
            if (!recipientsReady(draft)) return setLocalError({ penerima: t('Pesan.recipientsNeeded') });
            reload({}, ['selection', 'preview', 'fallback'], () => setStep(3));
        } else if (step === 3 && canSend) {
            setStep(4);
        }
    };

    const send = async () => {
        if (preview === null || template === null) return;
        if (when === 'nanti' && at === '') return setLocalError({ jadwal: t('Pesan.scheduleInvalid') });
        const later = when === 'nanti';
        const ok = await confirm({
            title: t(later ? 'Pesan.confirmLater' : 'Pesan.confirmTitle', [preview.valid]),
            description: later
                ? t('Pesan.confirmLaterText', [template.name, formatLocal(at, schedule.timezone)])
                : t('Pesan.confirmText', [template.name]),
            confirmLabel: t(later ? 'Pesan.confirmSchedule' : 'Pesan.confirmSend'),
            cancelLabel: t('Pesan.cancel'),
        });
        if (!ok) return;
        setSending(true);
        router.post(links.send, sendPayload(draft, when, at, token), {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => setSending(false),
        });
    };

    const titles = [
        t('Pesan.templateTitle'),
        t('Pesan.recipientsTitle'),
        t('Pesan.previewTitle'),
        t('Pesan.sendTitle'),
    ];

    let body: ReactNode;
    if (step === 1) {
        body = (
            <TemplateStep
                templates={templates}
                value={draft.templateId}
                onChange={(id) => change({ ...draft, templateId: id })}
                error={error('templat')}
                templatesUrl={links.templates}
            />
        );
    } else if (step === 2) {
        body = (
            <RecipientsStep
                draft={draft}
                filters={filters}
                found={found}
                indexUrl={links.index}
                error={error('penerima')}
                onChange={change}
            />
        );
    } else if (step === 3) {
        body = (
            <div className="flex flex-col gap-6">
                {preview && <PreviewStep preview={preview} />}
                {!provider.connected && fallback && fallback.total > 0 && (
                    <FallbackList fallback={fallback} onPage={(page) => reload({ halaman: page }, ['fallback'])} />
                )}
            </div>
        );
    } else {
        body = (
            <SendStep
                when={when}
                at={at}
                min={schedule.min}
                timezone={schedule.timezone}
                error={error('jadwal')}
                onWhen={(value) => {
                    setWhen(value);
                    setLocalError({});
                }}
                onAt={(value) => {
                    setAt(value);
                    setLocalError({});
                }}
            />
        );
    }

    const hasTemplates = templates.length > 0;

    return (
        <div className="flex flex-col gap-4">
            {!provider.connected && (
                <Notice tone="warning">
                    <p className="font-medium">{t('PesanStatus.noProvider.title')}</p>
                    <p>{t('PesanStatus.noProvider.text')}</p>
                    {provider.canSetUp && links.provider ? (
                        <a href={links.provider} className="font-medium underline">
                            {t('PesanStatus.noProvider.admin')}
                        </a>
                    ) : (
                        <p>{t('PesanStatus.noProvider.admin')}</p>
                    )}
                </Notice>
            )}
            {provider.fake && <Notice tone="info">{t('PesanStatus.fake')}</Notice>}

            <Steps current={step} />

            <Card>
                <CardHeader>
                    <CardTitle>
                        <h2>{titles[step - 1]}</h2>
                    </CardTitle>
                </CardHeader>
                <CardContent>{body}</CardContent>
                {hasTemplates && (
                    <CardFooter className="flex flex-wrap justify-between gap-2">
                        <div>
                            {step > 1 && (
                                <Button
                                    variant="outline"
                                    onClick={() => setStep(step - 1)}
                                    disabled={loading || sending}
                                >
                                    <Icon name="arrow-left-01-round" />
                                    {t('Pesan.back')}
                                </Button>
                            )}
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button asChild variant="ghost">
                                <a href={links.history}>
                                    <Icon name="time-04" />
                                    {t('Pesan.historyLink')}
                                </a>
                            </Button>
                            {step < 3 && (
                                <Button onClick={next} disabled={loading}>
                                    {loading && <Icon name="loading" className="animate-spin" />}
                                    {loading ? t('Pesan.loading') : t('Pesan.next')}
                                </Button>
                            )}
                            {step === 3 && canSend && <Button onClick={next}>{t('Pesan.next')}</Button>}
                            {step === STEP_KEYS.length && (
                                <Button onClick={send} disabled={sending || !canSend}>
                                    <Icon
                                        name={sending ? 'loading' : when === 'nanti' ? 'time-schedule' : 'whatsapp'}
                                        className={sending ? 'animate-spin' : undefined}
                                    />
                                    {t(when === 'nanti' ? 'Pesan.scheduleButton' : 'Pesan.sendButton')}
                                </Button>
                            )}
                        </div>
                    </CardFooter>
                )}
            </Card>
            {dialog}
        </div>
    );
}

KirimPesan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
