import { Link, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { StatusBadge, TextareaField, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';
import type { SharedProps } from '@/types';

import { formatRupiah, invoiceTone, paymentTone, subscriptionTone } from '../../Langganan/format';
import { ActionDialog } from '../Langganan/components/ActionDialog';
import { confirmSchema, rejectSchema } from './forms';
import type { ProofRow, ShowProps } from './types';

/**
 * One payment (`/pembayaran/{id}`): the details, the proof (preview, open, download), its invoice and the
 * subscription, and the decision (confirm or reject) while it is pending. Central data; the proof is streamed from the
 * school's private storage.
 */
export default function Show() {
    const {
        payment,
        invoice,
        schoolSubscription: subscription,
        extendsTo,
        canDecide,
    } = usePage<SharedProps & ShowProps>().props;
    const t = useT();
    const s = (key: string, replacements?: string[]) => t(`BillingPembayaran.show.${key}`, replacements);
    const date = (value: string) => <time dateTime={value}>{formatDate(value, 'id', { dateStyle: 'medium' })}</time>;
    const dateTime = (value: string) => (
        <time dateTime={value}>{formatDate(value, 'id', { dateStyle: 'medium', timeStyle: 'short' })}</time>
    );
    const empty = s('empty');

    return (
        <div className="grid items-start gap-6 xl:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle className="flex flex-wrap items-center gap-2">
                        {s('payment')}
                        <StatusBadge
                            group="payment"
                            status={payment.status}
                            tone={paymentTone[payment.status]}
                            label={payment.statusLabel}
                        />
                    </CardTitle>
                    <CardDescription>{t(`BillingPembayaran.source.${payment.source}`)}</CardDescription>
                </CardHeader>
                <CardContent>
                    <dl className="flex flex-col gap-3">
                        <Row label={t('BillingPembayaran.columns.school')} value={payment.school.name} />
                        <Row
                            label={t('BillingPembayaran.columns.amount')}
                            value={<span className="tabular-nums">{formatRupiah(payment.amount)}</span>}
                        />
                        <Row label={t('BillingPembayaran.columns.paidOn')} value={date(payment.paidOn)} />
                        <Row label={t('BillingPembayaran.columns.method')} value={payment.methodLabel} />
                        <Row label={s('reference')} value={payment.reference ?? empty} />
                        <Row label={s('note')} value={payment.note ?? empty} />
                        <Row label={s('submittedBy')} value={payment.submittedBy ?? empty} />
                        {payment.createdAt && (
                            <Row label={t('BillingPembayaran.columns.createdAt')} value={dateTime(payment.createdAt)} />
                        )}
                        {payment.decidedAt && <Row label={s('decidedAt')} value={dateTime(payment.decidedAt)} />}
                        {payment.decidedAt && <Row label={s('decidedBy')} value={payment.decidedBy ?? empty} />}
                        {payment.rejectionReason && (
                            <Row label={s('rejectionReason')} value={payment.rejectionReason} />
                        )}
                        {payment.extendedFrom && payment.extendedTo && (
                            <Row
                                label={s('extended')}
                                value={s('extendedValue', [
                                    formatDate(payment.extendedFrom, 'id', { dateStyle: 'medium' }),
                                    formatDate(payment.extendedTo, 'id', { dateStyle: 'medium' }),
                                ])}
                            />
                        )}
                        {payment.receiptNumber && (
                            <Row
                                label={s('receiptNumber')}
                                value={
                                    payment.receiptUrl ? (
                                        <a className="underline" href={payment.receiptUrl}>
                                            {payment.receiptNumber}
                                        </a>
                                    ) : (
                                        payment.receiptNumber
                                    )
                                }
                            />
                        )}
                    </dl>
                </CardContent>
            </Card>

            <div className="flex flex-col gap-6">
                {canDecide && <Decision paymentId={payment.id} extendsTo={extendsTo} />}

                <Card>
                    <CardHeader>
                        <CardTitle>{s('proofs')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {payment.proofs.length === 0 ? (
                            <p className="text-muted-foreground">{s('noProof')}</p>
                        ) : (
                            <ul className="flex flex-col gap-4">
                                {payment.proofs.map((proof) => (
                                    <Proof key={proof.id} proof={proof} open={s('open')} download={s('download')} />
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>

                {invoice && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex flex-wrap items-center gap-2">
                                {s('invoice')}
                                <StatusBadge
                                    group="invoice"
                                    status={invoice.status}
                                    tone={invoiceTone[invoice.status]}
                                    label={invoice.statusLabel}
                                />
                            </CardTitle>
                            <CardAction>
                                <Button asChild variant="outline" size="sm">
                                    <a href={invoice.pdfUrl}>
                                        <Icon name="file-download" aria-hidden />
                                        {s('invoicePdf')}
                                    </a>
                                </Button>
                            </CardAction>
                        </CardHeader>
                        <CardContent>
                            <dl className="flex flex-col gap-3">
                                <Row label={t('BillingPembayaran.columns.invoice')} value={invoice.number} />
                                <Row label={s('plan')} value={invoice.plan} />
                                <Row
                                    label={s('period')}
                                    value={s('extendedValue', [
                                        formatDate(invoice.periodStartsOn, 'id', { dateStyle: 'medium' }),
                                        formatDate(invoice.periodEndsOn, 'id', { dateStyle: 'medium' }),
                                    ])}
                                />
                                <Row
                                    label={t('BillingPembayaran.columns.amount')}
                                    value={<span className="tabular-nums">{formatRupiah(invoice.amount)}</span>}
                                />
                            </dl>
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle className="flex flex-wrap items-center gap-2">
                            {s('subscription')}
                            <StatusBadge
                                group="subscription"
                                status={subscription.status}
                                tone={subscriptionTone[subscription.status]}
                                label={subscription.statusLabel}
                            />
                        </CardTitle>
                        <CardAction>
                            <Button asChild variant="outline" size="sm">
                                <Link href={subscription.url}>
                                    <Icon name="school" aria-hidden />
                                    {s('subscriptionPage')}
                                </Link>
                            </Button>
                        </CardAction>
                    </CardHeader>
                    <CardContent>
                        <dl className="flex flex-col gap-3">
                            <Row label={s('plan')} value={subscription.plan ?? empty} />
                            <Row label={s('endsOn')} value={date(subscription.endsOn)} />
                        </dl>
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}

function Row({ label, value }: { label: string; value: ReactNode }) {
    return (
        <div className="flex flex-col gap-0.5 sm:flex-row sm:gap-4">
            <dt className="text-sm text-muted-foreground sm:w-44 sm:shrink-0">{label}</dt>
            <dd className="min-w-0 break-words">{value}</dd>
        </div>
    );
}

function Proof({ proof, open, download }: { proof: ProofRow; open: string; download: string }) {
    const image = proof.mimeType.startsWith('image/');

    return (
        <li className="flex flex-col gap-2">
            {image && (
                <a href={proof.url} target="_blank" rel="noreferrer" className="block">
                    <img
                        src={proof.url}
                        alt={proof.name}
                        loading="lazy"
                        className="mx-auto max-h-96 max-w-full rounded-md border object-contain"
                    />
                </a>
            )}
            <div className="flex flex-wrap items-center gap-2">
                <span className="w-full min-w-0 truncate text-sm sm:w-auto sm:flex-1" title={proof.name}>
                    {proof.name} · {Math.max(1, Math.round(proof.sizeBytes / 1024))} KB
                </span>
                <Button asChild variant="outline" size="sm">
                    <a href={proof.url} target="_blank" rel="noreferrer">
                        <Icon name="eye" aria-hidden />
                        {open}
                    </a>
                </Button>
                <Button asChild variant="outline" size="sm">
                    <a href={`${proof.url}?unduh=1`}>
                        <Icon name="download-04" aria-hidden />
                        {download}
                    </a>
                </Button>
            </div>
        </li>
    );
}

function Decision({ paymentId, extendsTo }: { paymentId: number; extendsTo: string | null }) {
    const t = useT();
    const a = (key: string, replacements?: string[]) => t(`BillingPembayaran.actions.${key}`, replacements);
    const [open, setOpen] = useState<'confirm' | 'reject' | null>(null);
    const confirmForm = useSpmbForm({ schema: confirmSchema(t), defaultValues: { reason: '' } });
    const rejectForm = useSpmbForm({ schema: rejectSchema(t), defaultValues: { reason: '' } });
    const until = extendsTo ? formatDate(extendsTo, 'id', { dateStyle: 'medium' }) : '';

    return (
        <Card>
            <CardHeader>
                <CardTitle>{a('title')}</CardTitle>
            </CardHeader>
            <CardContent className="flex flex-wrap gap-2">
                <Button type="button" onClick={() => setOpen('confirm')}>
                    <Icon name="checkmark-circle-02" aria-hidden />
                    {a('confirm')}
                </Button>
                <Button type="button" variant="destructive" onClick={() => setOpen('reject')}>
                    <Icon name="cancel-01" aria-hidden />
                    {a('reject')}
                </Button>
            </CardContent>
            <ActionDialog
                open={open === 'confirm'}
                onOpenChange={(next) => setOpen(next ? 'confirm' : null)}
                form={confirmForm}
                action={`/pembayaran/${paymentId}/terima`}
                title={a('confirm')}
                description={a('confirmDescription', [until])}
                submitLabel={a('confirm')}
                cancelLabel={a('cancel')}
            >
                <TextareaField name="reason" label={a('reasonOptional')} rows={3} />
            </ActionDialog>
            <ActionDialog
                open={open === 'reject'}
                onOpenChange={(next) => setOpen(next ? 'reject' : null)}
                form={rejectForm}
                action={`/pembayaran/${paymentId}/tolak`}
                title={a('reject')}
                description={a('rejectDescription')}
                submitLabel={a('reject')}
                cancelLabel={a('cancel')}
                destructive
            >
                <TextareaField name="reason" label={a('reasonRequired')} rows={3} required />
            </ActionDialog>
        </Card>
    );
}

Show.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
