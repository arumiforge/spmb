import { usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { DataTable, EmptyState, StatusBadge, type DataTableColumn } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { TableResult } from '@/lib/table-query';
import type { PageProps } from '@/types';

import type { Option } from '../../Pendaftaran/Pages/Admin/types';
import { nextTarget, rowTarget, type QueueRow, type ReviewTarget } from './components/documents';
import { ReviewDialog } from './components/ReviewDialog';

export type BerkasPeriksaProps = PageProps<{
    documents: TableResult<QueueRow>;
    filters: { types: Option[]; classes: Option[]; waves: Option[] };
}>;

/**
 * One upload as a card on phones (DataTable `card`): applicant, document, file, sent time, status and the
 * review button.
 */
function QueueCard({ row, action }: { row: QueueRow; action: ReactNode }) {
    return (
        <article className="flex flex-col gap-2" data-slot="queue-card">
            <div className="flex items-start justify-between gap-3">
                <div className="flex min-w-0 flex-col gap-0.5">
                    <a href={row.registration.url} className="font-medium break-words hover:underline">
                        {row.registration.name}
                    </a>
                    <span className="font-mono text-xs text-muted-foreground tabular-nums">
                        {row.registration.number}
                    </span>
                </div>
                <StatusBadge group="document" status={row.status} label={row.statusLabel} className="shrink-0" />
            </div>
            <div className="flex min-w-0 flex-col gap-0.5 text-sm">
                <span className="font-medium">{row.type.name}</span>
                {row.file && (
                    <span className="truncate text-muted-foreground">
                        {row.file.name} · {row.file.size}
                    </span>
                )}
                {row.file?.uploadedAt && <span className="text-xs text-muted-foreground">{row.file.uploadedAt}</span>}
            </div>
            {action && <div className="flex justify-end">{action}</div>}
        </article>
    );
}

/**
 * Periksa Berkas (/admin/berkas): uploads of the current academic year, waiting ones first by default and
 * oldest first. "Periksa" opens the shared review dialog; after a verdict the table reloads and, when
 * chosen, the next waiting upload opens.
 */
export default function Periksa() {
    const { documents, filters } = usePage<BerkasPeriksaProps>().props;
    const t = useT();
    const [target, setTarget] = useState<ReviewTarget | null>(null);
    const [continueNext, setContinueNext] = useState(true);

    const reviewButton = (row: QueueRow) => {
        const next = rowTarget(row);

        return (
            next && (
                <Button
                    type="button"
                    size="sm"
                    variant={row.status === 'diunggah' ? 'default' : 'outline'}
                    onClick={() => setTarget(next)}
                    aria-label={`${t('Berkas.actionReview')} ${row.type.name} ${row.registration.name}`}
                >
                    <Icon name="file-verified" />
                    {t('Berkas.actionReview')}
                </Button>
            )
        );
    };

    const columns: DataTableColumn<QueueRow>[] = [
        {
            id: 'nama',
            header: t('Berkas.colApplicant'),
            cell: ({ row }) => (
                <div className="min-w-44">
                    <a href={row.original.registration.url} className="font-medium hover:underline">
                        {row.original.registration.name}
                    </a>
                    <p className="text-muted-foreground">{row.original.registration.number}</p>
                </div>
            ),
        },
        {
            id: 'jenis',
            header: t('Berkas.colDocument'),
            enableSorting: false,
            cell: ({ row }) => <span className="whitespace-nowrap">{row.original.type.name}</span>,
        },
        {
            id: 'file',
            header: t('Berkas.colFile'),
            enableSorting: false,
            cell: ({ row }) =>
                row.original.file ? (
                    <div className="max-w-56">
                        <p className="truncate">{row.original.file.name}</p>
                        <p className="text-muted-foreground">{row.original.file.size}</p>
                    </div>
                ) : (
                    '–'
                ),
        },
        {
            id: 'dikirim',
            header: t('Berkas.colUploaded'),
            cell: ({ row }) => <span className="whitespace-nowrap">{row.original.file?.uploadedAt ?? '–'}</span>,
        },
        {
            id: 'status',
            header: t('Berkas.colStatus'),
            enableSorting: false,
            cell: ({ row }) => (
                <StatusBadge group="document" status={row.original.status} label={row.original.statusLabel} />
            ),
        },
        {
            id: 'aksi',
            header: () => <span className="sr-only">{t('Berkas.colActions')}</span>,
            enableSorting: false,
            cell: ({ row }) => <div className="text-end">{reviewButton(row.original)}</div>,
        },
    ];

    return (
        <>
            <DataTable
                columns={columns}
                result={documents}
                prop="documents"
                caption={t('Berkas.queueTable')}
                searchPlaceholder={t('Berkas.searchLabel')}
                getRowId={(row) => String(row.id)}
                card={(row) => <QueueCard row={row} action={reviewButton(row)} />}
                filters={[
                    {
                        key: 'status',
                        label: t('Berkas.statusFilter'),
                        allLabel: t('Berkas.statusWaiting'),
                        options: [
                            { value: 'semua', label: t('Berkas.statusAll') },
                            { value: 'diterima', label: t('Status.document.diterima') },
                            { value: 'perlu_diperbaiki', label: t('Status.document.perlu_diperbaiki') },
                            { value: 'ditolak', label: t('Status.document.ditolak') },
                        ],
                    },
                    {
                        key: 'jenis',
                        label: t('Berkas.typeFilter'),
                        allLabel: t('Berkas.allTypes'),
                        options: filters.types,
                    },
                    {
                        key: 'kelas',
                        label: t('Berkas.classFilter'),
                        allLabel: t('Berkas.allClasses'),
                        options: filters.classes,
                    },
                    {
                        key: 'gelombang',
                        label: t('Berkas.waveFilter'),
                        allLabel: t('Berkas.allWaves'),
                        options: filters.waves,
                    },
                ]}
                toolbar={
                    <div className="flex items-center gap-2">
                        <Checkbox
                            id="periksa-berikutnya"
                            checked={continueNext}
                            onCheckedChange={(value) => setContinueNext(value === true)}
                        />
                        <Label htmlFor="periksa-berikutnya" className="text-sm font-normal">
                            {t('Berkas.reviewNext')}
                        </Label>
                    </div>
                }
                empty={
                    <EmptyState
                        compact
                        icon="task-done-02:rounded-bulk"
                        title={t('Berkas.queueEmptyTitle')}
                        description={t('Berkas.queueEmptyText')}
                    />
                }
            />
            {/* After a verdict the next upload is the first waiting row other than the one just checked (the
                rows of the page the verdict was sent from; the reloaded table shows the same order). */}
            <ReviewDialog
                target={target}
                onClose={() => setTarget(null)}
                preserveState
                onDone={() => setTarget(continueNext && target ? nextTarget(documents.data, target.id) : null)}
            />
        </>
    );
}

Periksa.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
