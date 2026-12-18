import { Link, usePage } from '@inertiajs/react';
import { useEffect, useState, type ReactNode } from 'react';

import {
    DataTable,
    EmptyState,
    InputField,
    RadioGroupField,
    SelectField,
    StatusBadge,
    SwitchField,
    TextareaField,
    useSpmbForm,
    type DataTableColumn,
} from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT, type TFunction } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';
import type { SharedProps } from '@/types';

import { formatRupiah, paymentTone, plainAmount } from '../../Langganan/format';
import { ActionDialog } from '../Langganan/components/ActionDialog';
import { localToday, recordSchema } from './forms';
import type { IndexProps, PayableSchool, PaymentRow } from './types';

/**
 * Subscription payments of every school (`/pembayaran`, central hosts only): pending first, filters by status and
 * school, and "Catat pembayaran" for a payment received outside the school page. Phone screens show each row as a card.
 */
export default function Index() {
    const { payments, statuses, methods, schools, pendingCount } = usePage<SharedProps & IndexProps>().props;
    const t = useT();
    const [recording, setRecording] = useState(false);
    const filtered = Object.keys(payments.meta.filters ?? {}).length > 0;

    return (
        <div className="flex flex-col gap-4">
            {pendingCount > 0 && (
                <p role="status" className="flex items-start gap-2 rounded-md bg-muted p-3">
                    <Icon name="time-quarter-pass" aria-hidden className="mt-0.5 shrink-0" />
                    {t('BillingPembayaran.pending', [String(pendingCount)])}
                </p>
            )}

            <DataTable
                columns={columns(t)}
                result={payments}
                prop="payments"
                caption={t('BillingPembayaran.title')}
                searchable={false}
                filters={[
                    {
                        key: 'status',
                        label: t('BillingPembayaran.filters.status'),
                        allLabel: t('BillingPembayaran.filters.allStatuses'),
                        options: statuses,
                    },
                    {
                        key: 'school',
                        label: t('BillingPembayaran.filters.school'),
                        allLabel: t('BillingPembayaran.filters.allSchools'),
                        options: schools.map((school) => ({ value: school.slug, label: school.name })),
                    },
                ]}
                toolbar={
                    <Button type="button" onClick={() => setRecording(true)} disabled={schools.length === 0}>
                        <Icon name="add-01" aria-hidden />
                        {t('BillingPembayaran.record.open')}
                    </Button>
                }
                empty={
                    <EmptyState
                        compact
                        icon="wallet-01"
                        title={t(filtered ? 'BillingPembayaran.emptyFiltered' : 'BillingPembayaran.empty')}
                        description={schools.length === 0 ? t('BillingPembayaran.record.noSchools') : undefined}
                    />
                }
                getRowId={(row) => String(row.id)}
            />

            {schools.length > 0 && (
                <RecordDialog open={recording} onOpenChange={setRecording} schools={schools} methods={methods} />
            )}
        </div>
    );
}

function RecordDialog({
    open,
    onOpenChange,
    schools,
    methods,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    schools: PayableSchool[];
    methods: IndexProps['methods'];
}) {
    const t = useT();
    const first = schools.find((school) => !school.hasPending) ?? schools[0];
    const form = useSpmbForm({
        schema: recordSchema(
            t,
            schools.map((school) => school.slug),
            methods.map((method) => method.value),
        ),
        defaultValues: {
            school: first?.slug ?? '',
            amount: first?.amount ? plainAmount(first.amount) : '',
            paid_on: localToday(),
            method: methods[0]?.value ?? '',
            reference: '',
            note: '',
            confirm: true,
            reason: '',
        },
    });
    const field = (key: string) => t(`BillingPembayaran.record.${key}`);
    const picked = form.watch('school');

    // Picking another school fills in its open invoice (or plan price) as the amount.
    useEffect(() => {
        const school = schools.find((row) => row.slug === picked);
        if (school?.amount) {
            form.setValue('amount', plainAmount(school.amount));
        }
    }, [picked, schools, form]);

    return (
        <ActionDialog
            open={open}
            onOpenChange={onOpenChange}
            form={form}
            action="/pembayaran"
            title={field('title')}
            description={field('description')}
            submitLabel={field('submit')}
            cancelLabel={field('cancel')}
        >
            <SelectField
                name="school"
                label={field('school')}
                options={schools.map((school) => ({
                    value: school.slug,
                    label: school.hasPending ? t('BillingPembayaran.record.schoolPending', [school.name]) : school.name,
                }))}
                required
            />
            <div className="grid gap-4 sm:grid-cols-2">
                <InputField name="amount" label={field('amount')} inputMode="decimal" required />
                <InputField name="paid_on" type="date" label={field('paidOn')} required />
            </div>
            <RadioGroupField name="method" label={field('method')} options={methods} orientation="row" required />
            <InputField name="reference" label={field('reference')} />
            <TextareaField name="note" label={field('note')} rows={2} />
            <SwitchField name="confirm" label={field('confirm')} />
            <TextareaField name="reason" label={field('reason')} rows={2} />
        </ActionDialog>
    );
}

function columns(t: TFunction): DataTableColumn<PaymentRow>[] {
    return [
        {
            id: 'school',
            header: t('BillingPembayaran.columns.school'),
            enableSorting: false,
            meta: { card: 'title' },
            cell: ({ row }) => (
                <div className="flex flex-col">
                    <span className="font-medium">{row.original.school.name}</span>
                    <span className="text-sm text-muted-foreground">
                        {t(`BillingPembayaran.source.${row.original.source}`)}
                    </span>
                </div>
            ),
        },
        {
            id: 'amount',
            header: t('BillingPembayaran.columns.amount'),
            enableSorting: false,
            cell: ({ row }) => <span className="tabular-nums">{formatRupiah(row.original.amount)}</span>,
        },
        {
            id: 'paidOn',
            header: t('BillingPembayaran.columns.paidOn'),
            enableSorting: false,
            cell: ({ row }) => (
                <time dateTime={row.original.paidOn}>
                    {formatDate(row.original.paidOn, 'id', { dateStyle: 'medium' })}
                </time>
            ),
        },
        {
            id: 'method',
            header: t('BillingPembayaran.columns.method'),
            enableSorting: false,
            cell: ({ row }) => row.original.methodLabel,
        },
        {
            id: 'status',
            header: t('BillingPembayaran.columns.status'),
            enableSorting: false,
            cell: ({ row }) => (
                <StatusBadge
                    group="payment"
                    status={row.original.status}
                    tone={paymentTone[row.original.status]}
                    label={row.original.statusLabel}
                />
            ),
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">{t('BillingPembayaran.show.open')}</span>,
            enableSorting: false,
            meta: { card: 'actions' },
            cell: ({ row }) => (
                <Button variant="outline" size="sm" asChild>
                    <Link href={`/pembayaran/${row.original.id}`}>
                        <Icon name="eye" aria-hidden />
                        {t('BillingPembayaran.show.open')}
                    </Link>
                </Button>
            ),
        },
    ];
}

Index.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
