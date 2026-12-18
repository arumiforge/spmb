import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import {
    EmptyState,
    FileField,
    InputField,
    RadioGroupField,
    SpmbForm,
    StatusBadge,
    SubmitButton,
    TextareaField,
    useSpmbForm,
} from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT, type TFunction } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';
import type { SharedProps } from '@/types';

import { formatRupiah, invoiceTone, paymentTone, plainAmount, subscriptionTone } from './format';
import { paymentSchema, sizeLabel } from './payment-form';
import type { InvoiceRow, LanggananProps, PaymentRow } from './types';

/**
 * The school's subscription (`/langganan`, Super Admin only): the plan and its last day, the invoice to pay, the
 * form to send a proof of payment (one waiting at a time), and the lists of invoices and payments.
 */
export default function Index() {
    const props = usePage<SharedProps & LanggananProps>().props;
    const t = useT();

    return (
        <div className="flex flex-col gap-6">
            <div className="grid gap-6 xl:grid-cols-2">
                <CurrentCard {...props} t={t} />
                <InvoiceCard {...props} t={t} />
            </div>
            <PayCard {...props} t={t} />
            <div className="grid gap-6 xl:grid-cols-2">
                <InvoiceList invoices={props.invoices} t={t} />
                <PaymentList payments={props.payments} t={t} />
            </div>
        </div>
    );
}

const day = (value: string) => <time dateTime={value}>{formatDate(value, 'id', { dateStyle: 'medium' })}</time>;

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex flex-col gap-0.5 sm:flex-row sm:gap-4">
            <dt className="text-sm text-muted-foreground sm:w-44 sm:shrink-0">{label}</dt>
            <dd className="min-w-0 break-words">{children}</dd>
        </div>
    );
}

function CurrentCard({ current: subscription, t }: LanggananProps & { t: TFunction }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex flex-wrap items-center gap-2">
                    {t('BillingSekolah.page.current')}
                    {subscription && (
                        <StatusBadge
                            group="subscription"
                            status={subscription.status}
                            tone={subscriptionTone[subscription.status]}
                            label={subscription.statusLabel}
                        />
                    )}
                </CardTitle>
                {subscription && <CardDescription>{subscription.statusHint}</CardDescription>}
            </CardHeader>
            <CardContent>
                {subscription ? (
                    <dl className="flex flex-col gap-3">
                        <Row label={t('BillingSekolah.page.plan')}>{subscription.plan ?? '-'}</Row>
                        {subscription.price !== null && (
                            <Row label={t('BillingSekolah.page.price')}>
                                {formatRupiah(subscription.price)} {subscription.period}
                            </Row>
                        )}
                        <Row label={t('BillingSekolah.page.endsOn')}>{day(subscription.endsOn)}</Row>
                    </dl>
                ) : (
                    <EmptyState
                        compact
                        icon="wallet-01"
                        title={t('BillingSekolah.page.noneTitle')}
                        description={t('BillingSekolah.page.noneDescription')}
                    />
                )}
            </CardContent>
        </Card>
    );
}

function InvoiceCard({ openInvoice, canOpenInvoice, t }: LanggananProps & { t: TFunction }) {
    const [busy, setBusy] = useState(false);
    const create = () =>
        router.post(
            '/langganan/tagihan',
            {},
            { preserveScroll: true, onStart: () => setBusy(true), onFinish: () => setBusy(false) },
        );

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('BillingSekolah.page.invoice.title')}</CardTitle>
                {!openInvoice && canOpenInvoice && (
                    <CardDescription>{t('BillingSekolah.page.invoice.createHint')}</CardDescription>
                )}
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                {openInvoice ? (
                    <>
                        <dl className="flex flex-col gap-3">
                            <Row label={t('BillingSekolah.page.invoice.number')}>
                                <span className="font-mono">{openInvoice.number}</span>
                            </Row>
                            <Row label={t('BillingSekolah.page.invoice.period')}>
                                {day(openInvoice.periodStartsOn)} – {day(openInvoice.periodEndsOn)}
                            </Row>
                            <Row label={t('BillingSekolah.page.invoice.amount')}>
                                <span className="font-semibold">{formatRupiah(openInvoice.amount)}</span>
                            </Row>
                            <Row label={t('BillingSekolah.page.invoice.dueOn')}>{day(openInvoice.dueOn)}</Row>
                        </dl>
                        <div>
                            <Button asChild variant="outline">
                                <a href={openInvoice.pdfUrl}>
                                    <Icon name="file-download" aria-hidden />
                                    {t('BillingSekolah.page.invoice.download')}
                                </a>
                            </Button>
                        </div>
                    </>
                ) : (
                    <>
                        <p className="text-muted-foreground">{t('BillingSekolah.page.invoice.none')}</p>
                        {canOpenInvoice && (
                            <div>
                                <Button type="button" onClick={create} disabled={busy}>
                                    <Icon name="add-01" aria-hidden />
                                    {t('BillingSekolah.page.invoice.create')}
                                </Button>
                            </div>
                        )}
                    </>
                )}
            </CardContent>
        </Card>
    );
}

function PayCard(props: LanggananProps & { t: TFunction }) {
    const { hasPending, canPay, t } = props;

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('BillingSekolah.page.pay.title')}</CardTitle>
                {canPay && <CardDescription>{t('BillingSekolah.page.pay.description')}</CardDescription>}
            </CardHeader>
            <CardContent>
                {hasPending ? (
                    <p role="status" className="flex items-start gap-2 rounded-md bg-muted p-3">
                        <Icon name="time-quarter-pass" aria-hidden className="mt-0.5 shrink-0" />
                        {t('BillingSekolah.page.pay.pending')}
                    </p>
                ) : canPay ? (
                    <PayForm {...props} />
                ) : (
                    <p className="text-muted-foreground">{t('BillingSekolah.page.pay.closed')}</p>
                )}
            </CardContent>
        </Card>
    );
}

function PayForm({ form: options, today, t }: LanggananProps & { t: TFunction }) {
    const form = useSpmbForm({
        schema: paymentSchema(
            t,
            today,
            options.methods.map((method) => method.value),
            options.proofMaxKb,
        ),
        defaultValues: {
            amount: plainAmount(options.amount),
            paid_on: today,
            method: options.methods[0]?.value ?? '',
            reference: '',
            note: '',
            proof: [],
        },
    });

    return (
        <SpmbForm
            form={form}
            action="/langganan/pembayaran"
            transform={(values) => ({ ...values, proof: values.proof[0] })}
            visitOptions={{ preserveScroll: true }}
            className="flex flex-col gap-5"
        >
            <div className="grid gap-4 md:grid-cols-2">
                <InputField name="amount" inputMode="decimal" label={t('BillingSekolah.page.pay.amount')} required />
                <InputField name="paid_on" type="date" label={t('BillingSekolah.page.pay.paidOn')} required />
            </div>
            <RadioGroupField
                name="method"
                label={t('BillingSekolah.page.pay.method')}
                options={options.methods}
                orientation="row"
                required
            />
            <div className="grid gap-4 md:grid-cols-2">
                <InputField
                    name="reference"
                    label={t('BillingSekolah.page.pay.reference')}
                    description={t('BillingSekolah.page.pay.referenceHint')}
                />
                <TextareaField
                    name="note"
                    rows={2}
                    label={t('BillingSekolah.page.pay.note')}
                    description={t('BillingSekolah.page.pay.noteHint')}
                />
            </div>
            <FileField
                name="proof"
                label={t('BillingSekolah.page.pay.proof')}
                description={`${t('BillingSekolah.page.pay.proofHint')} ${t('BillingSekolah.validation.proofSize').replace(':size', sizeLabel(options.proofMaxKb))}`}
                accept={options.proofTypes}
                maxSize={options.proofMaxKb * 1024}
                maxFiles={1}
                required
            />
            <div>
                <SubmitButton>
                    <Icon name="upload-04" aria-hidden />
                    {t('BillingSekolah.page.pay.submit')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}

function InvoiceList({ invoices, t }: { invoices: InvoiceRow[]; t: TFunction }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('BillingSekolah.page.invoices.title')}</CardTitle>
            </CardHeader>
            <CardContent>
                {invoices.length === 0 ? (
                    <p className="text-muted-foreground">{t('BillingSekolah.page.invoices.empty')}</p>
                ) : (
                    <ul className="flex flex-col divide-y">
                        {invoices.map((invoice) => (
                            <li key={invoice.id} className="flex flex-col gap-1.5 py-3 first:pt-0 last:pb-0">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <span className="font-mono text-sm">{invoice.number}</span>
                                    <StatusBadge
                                        group="invoice"
                                        status={invoice.status}
                                        tone={invoiceTone[invoice.status]}
                                        label={invoice.statusLabel}
                                    />
                                </div>
                                <p className="text-sm">
                                    {invoice.plan} · {day(invoice.periodStartsOn)} – {day(invoice.periodEndsOn)}
                                </p>
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <span className="font-semibold">{formatRupiah(invoice.amount)}</span>
                                    <Button asChild variant="ghost" size="sm">
                                        <a href={invoice.pdfUrl}>
                                            <Icon name="file-download" aria-hidden />
                                            {t('BillingSekolah.page.invoice.download')}
                                        </a>
                                    </Button>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

function PaymentList({ payments, t }: { payments: PaymentRow[]; t: TFunction }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('BillingSekolah.page.payments.title')}</CardTitle>
            </CardHeader>
            <CardContent>
                {payments.length === 0 ? (
                    <p className="text-muted-foreground">{t('BillingSekolah.page.payments.empty')}</p>
                ) : (
                    <ul className="flex flex-col divide-y">
                        {payments.map((payment) => (
                            <li key={payment.id} className="flex flex-col gap-1.5 py-3 first:pt-0 last:pb-0">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <span className="font-semibold">{formatRupiah(payment.amount)}</span>
                                    <StatusBadge
                                        group="payment"
                                        status={payment.status}
                                        tone={paymentTone[payment.status]}
                                        label={payment.statusLabel}
                                    />
                                </div>
                                <p className="text-sm text-muted-foreground">
                                    {t('BillingSekolah.page.payments.paidOn')} {day(payment.paidOn)} · {payment.method}
                                    {payment.reference && ` · ${payment.reference}`}
                                    {payment.invoiceNumber && (
                                        <>
                                            {' · '}
                                            <span className="font-mono">{payment.invoiceNumber}</span>
                                        </>
                                    )}
                                </p>
                                {payment.rejectionReason && (
                                    <p className="text-sm text-destructive">
                                        {t('BillingSekolah.page.payments.rejected', {
                                            reason: payment.rejectionReason,
                                        })}
                                    </p>
                                )}
                                {payment.extendedTo && (
                                    <p className="text-sm">
                                        {t('BillingSekolah.page.payments.extended', {
                                            date: formatDate(payment.extendedTo, 'id', { dateStyle: 'long' }),
                                        })}
                                    </p>
                                )}
                                {payment.receiptUrl && (
                                    <div>
                                        <Button asChild variant="ghost" size="sm">
                                            <a href={payment.receiptUrl}>
                                                <Icon name="file-download" aria-hidden />
                                                {t('BillingSekolah.page.payments.receipt')}
                                            </a>
                                        </Button>
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

Index.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
