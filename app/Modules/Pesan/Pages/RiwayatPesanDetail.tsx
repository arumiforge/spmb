import { router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { DataTable, EmptyState, useConfirm, type DataTableColumn } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { MessageStatus } from './riwayat/MessageStatus';
import { MessageTimes } from './riwayat/MessageTimes';
import { RetryButton } from './riwayat/RetryButton';
import { StatusCounts } from './riwayat/StatusCounts';
import type { MessageRow, RiwayatPesanDetailProps } from './riwayat/types';

/**
 * One send-out (/admin/pesan/riwayat/<id>, pesan.kirim): its details, the count per delivery state and every
 * message with its state, times and error. A failed message can be sent again one by one or all at once; a
 * scheduled send-out can be cancelled before its time.
 */
export default function RiwayatPesanDetail() {
    const { batch, messages, statuses, provider, links } = usePage<RiwayatPesanDetailProps>().props;
    const t = useT();
    const { confirm, dialog } = useConfirm();

    const retryAll = async () => {
        if (links.retryAll === null) return;
        const url = links.retryAll;
        const ok = await confirm({
            title: t('Pesan.retryAllTitle', [batch.failed]),
            description: t('Pesan.retryAllText'),
            confirmLabel: t('Pesan.retryConfirm'),
            cancelLabel: t('Pesan.cancel'),
        });
        if (ok) router.post(url, {}, { preserveScroll: true });
    };

    const cancel = async () => {
        if (links.cancel === null) return;
        const url = links.cancel;
        const ok = await confirm({
            title: t('Pesan.cancelTitle', [batch.waiting]),
            description: t('Pesan.cancelText'),
            confirmLabel: t('Pesan.cancelConfirm'),
            cancelLabel: t('Pesan.back'),
            tone: 'destructive',
        });
        if (ok) router.post(url, {}, { preserveScroll: true });
    };

    const child = (row: MessageRow) =>
        row.registrationUrl ? (
            <a href={row.registrationUrl} className="font-medium hover:underline">
                {row.name}
            </a>
        ) : (
            <span className="font-medium">{row.name}</span>
        );

    const columns: DataTableColumn<MessageRow>[] = [
        {
            id: 'nama',
            header: t('Pesan.colChild'),
            cell: ({ row }) => (
                <div className="flex min-w-40 flex-col gap-0.5">
                    {child(row.original)}
                    <span className="text-sm text-muted-foreground">{row.original.number}</span>
                </div>
            ),
        },
        {
            id: 'nomor',
            header: t('Pesan.colPhone'),
            enableSorting: false,
            cell: ({ row }) => <span className="font-mono text-sm whitespace-nowrap">{row.original.phone}</span>,
        },
        {
            id: 'status',
            header: t('Pesan.colStatus'),
            cell: ({ row }) => <MessageStatus status={row.original.status} label={row.original.statusLabel} />,
        },
        {
            id: 'waktu',
            header: t('Pesan.colTimes'),
            enableSorting: false,
            cell: ({ row }) => <MessageTimes row={row.original} />,
        },
        {
            id: 'keterangan',
            header: t('Pesan.colError'),
            enableSorting: false,
            cell: ({ row }) => (
                <span className="block min-w-32 text-sm text-muted-foreground">{row.original.error ?? '–'}</span>
            ),
        },
        {
            id: 'aksi',
            header: () => <span className="sr-only">{t('Pesan.retry')}</span>,
            enableSorting: false,
            cell: ({ row }) => (
                <div className="text-end">
                    <RetryButton row={row.original} />
                </div>
            ),
        },
    ];

    const meta: [string, ReactNode][] = [
        [t('Pesan.metaTemplate'), batch.template],
        [t('Pesan.metaKind'), batch.kindLabel],
        [t('Pesan.metaWho'), batch.by],
        [t('Pesan.metaWhen'), batch.createdAt],
        [t('Pesan.metaSchedule'), batch.scheduledAt ?? t('Pesan.now')],
        [t('Pesan.metaTotal'), batch.total],
        [t('Pesan.metaSkipped'), batch.skipped],
    ];

    return (
        <div className="flex flex-col gap-4">
            <div className="flex flex-wrap items-center gap-2">
                <Button asChild variant="outline">
                    <a href={links.back}>
                        <Icon name="arrow-left-01-round" />
                        {t('Pesan.backToHistory')}
                    </a>
                </Button>
                {links.retryAll !== null && (
                    <Button onClick={retryAll}>
                        <Icon name="repeat" />
                        {t('Pesan.retryAll', [batch.failed])}
                    </Button>
                )}
                {links.cancel !== null && (
                    <Button variant="destructive" onClick={cancel}>
                        <Icon name="cancel-01" />
                        {t('Pesan.cancelBatch')}
                    </Button>
                )}
            </div>

            {!provider.connected && (
                <Notice tone="warning">
                    <p className="font-medium">{t('PesanStatus.noProvider.title')}</p>
                    <p>{t('PesanStatus.noProvider.admin')}</p>
                </Notice>
            )}

            <Card>
                <CardHeader>
                    <CardTitle>{t('Pesan.batchDetails')}</CardTitle>
                </CardHeader>
                <CardContent className="flex flex-col gap-4">
                    <dl className="grid gap-x-6 gap-y-3 sm:grid-cols-2 xl:grid-cols-4">
                        {meta.map(([label, value]) => (
                            <div key={label} className="flex min-w-0 flex-col gap-0.5">
                                <dt className="text-sm text-muted-foreground">{label}</dt>
                                <dd className="font-medium break-words">{value}</dd>
                            </div>
                        ))}
                    </dl>
                    <StatusCounts counts={batch.counts} />
                </CardContent>
            </Card>

            <DataTable
                columns={columns}
                result={messages}
                prop="messages"
                caption={t('Pesan.messagesTable')}
                searchPlaceholder={t('Pesan.messagesSearch')}
                getRowId={(row) => String(row.id)}
                card={(row) => (
                    <article className="flex flex-col gap-2" data-slot="message-card">
                        <div className="flex flex-wrap items-start justify-between gap-2">
                            <div className="flex min-w-0 flex-col gap-0.5">
                                {child(row)}
                                <span className="text-sm text-muted-foreground">
                                    {row.number} · <span className="font-mono">{row.phone}</span>
                                </span>
                            </div>
                            <MessageStatus status={row.status} label={row.statusLabel} />
                        </div>
                        <MessageTimes row={row} />
                        {row.error && <p className="text-sm text-muted-foreground">{row.error}</p>}
                        <div>
                            <RetryButton row={row} />
                        </div>
                    </article>
                )}
                filters={[
                    {
                        key: 'status',
                        label: t('Pesan.filterStatus'),
                        allLabel: t('Pesan.allStatus'),
                        options: statuses,
                    },
                ]}
                empty={<EmptyState compact icon="inbox" title={t('Pesan.messagesEmpty')} />}
            />
            {dialog}
        </div>
    );
}

RiwayatPesanDetail.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
