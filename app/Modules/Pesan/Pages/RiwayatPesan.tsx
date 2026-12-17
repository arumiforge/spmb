import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, type DataTableColumn } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { StatusCounts } from './riwayat/StatusCounts';
import type { BatchRow, RiwayatPesanProps } from './riwayat/types';

/**
 * Riwayat Pesan (/admin/pesan/riwayat, pesan.kirim): every send-out, newest first, manual and automatic, with the
 * count of messages per delivery state. Each row opens the send-out with its messages.
 */
export default function RiwayatPesan() {
    const { batches, kinds, links } = usePage<RiwayatPesanProps>().props;
    const t = useT();

    const open = (row: BatchRow) => (
        <Button asChild size="sm" variant="outline">
            <a href={row.url} aria-label={t('Pesan.openFor', [row.title])}>
                <Icon name="view" />
                {t('Pesan.open')}
            </a>
        </Button>
    );

    const sendButton = (
        <Button asChild>
            <a href={links.send}>
                <Icon name="whatsapp" />
                {t('Pesan.title')}
            </a>
        </Button>
    );

    const recipients = (row: BatchRow) => (
        <span className="whitespace-nowrap">
            {t('Pesan.recipientsCount', [row.messages])}
            {row.skipped > 0 && (
                <span className="text-muted-foreground"> · {t('Pesan.skippedCount', [row.skipped])}</span>
            )}
        </span>
    );

    const columns: DataTableColumn<BatchRow>[] = [
        {
            id: 'judul',
            header: t('Pesan.colSendout'),
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex min-w-48 flex-col gap-0.5">
                    <a href={row.original.url} className="font-medium hover:underline">
                        {row.original.title}
                    </a>
                    <span className="text-sm text-muted-foreground">
                        {row.original.kindLabel} · {row.original.template}
                    </span>
                </div>
            ),
        },
        {
            id: 'oleh',
            header: t('Pesan.colWho'),
            enableSorting: false,
            cell: ({ row }) => <span className="whitespace-nowrap">{row.original.by}</span>,
        },
        {
            id: 'dibuat',
            header: t('Pesan.colWhen'),
            cell: ({ row }) => <span className="whitespace-nowrap">{row.original.createdAt}</span>,
        },
        {
            id: 'jadwal',
            header: t('Pesan.colSchedule'),
            cell: ({ row }) => <span className="whitespace-nowrap">{row.original.scheduledAt ?? t('Pesan.now')}</span>,
        },
        {
            id: 'penerima',
            header: t('Pesan.colRecipients'),
            enableSorting: false,
            cell: ({ row }) => recipients(row.original),
        },
        {
            id: 'status',
            header: t('Pesan.colCounts'),
            enableSorting: false,
            cell: ({ row }) => <StatusCounts counts={row.original.counts} />,
        },
        {
            id: 'aksi',
            header: () => <span className="sr-only">{t('Pesan.open')}</span>,
            enableSorting: false,
            cell: ({ row }) => <div className="text-end">{open(row.original)}</div>,
        },
    ];

    return (
        <DataTable
            columns={columns}
            result={batches}
            prop="batches"
            caption={t('Pesan.historyTable')}
            searchPlaceholder={t('Pesan.historySearch')}
            getRowId={(row) => String(row.id)}
            toolbar={sendButton}
            card={(row) => (
                <article className="flex flex-col gap-2" data-slot="batch-card">
                    <a href={row.url} className="font-medium hover:underline">
                        {row.title}
                    </a>
                    <p className="text-sm text-muted-foreground">
                        {row.kindLabel} · {row.by}
                    </p>
                    <p className="text-sm">
                        {row.scheduledAt ? t('Pesan.scheduledFor', [row.scheduledAt]) : row.createdAt}
                    </p>
                    <p className="text-sm">{recipients(row)}</p>
                    <StatusCounts counts={row.counts} />
                    <div>{open(row)}</div>
                </article>
            )}
            filters={[{ key: 'jenis', label: t('Pesan.filterKind'), allLabel: t('Pesan.allKinds'), options: kinds }]}
            empty={
                <EmptyState
                    compact
                    icon="message-multiple-01"
                    title={t('Pesan.historyEmpty')}
                    description={t('Pesan.historyEmptyText')}
                    action={sendButton}
                />
            }
        />
    );
}

RiwayatPesan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
