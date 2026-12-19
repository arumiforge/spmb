import { router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, StatusBadge, type DataTableColumn } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT, type TFunction } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';
import type { SharedProps } from '@/types';

import { DocumentsPanel } from './components/DocumentsPanel';
import type { AntreanProps, QueueRow } from './types';

/** Opens (or closes) one registration's documents: a partial reload keeps the table and the filters. */
function openRegistration(id: number | null) {
    const params = new URLSearchParams(window.location.search);

    if (id === null) {
        params.delete('buka');
    } else {
        params.set('buka', String(id));
    }

    const query = params.toString();
    router.get(
        `${window.location.pathname}${query ? `?${query}` : ''}`,
        {},
        {
            only: ['opened'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

/**
 * The Berkas queue (D-253, pendaftar.verifikasi): registrations of this school year, those with documents waiting
 * for a check first. A row opens the registration's documents in a side sheet (DocumentsPanel). On small screens
 * each row becomes a card (DataTable).
 */
export default function Antrean() {
    const { registrations, typeOptions, waveOptions, statusOptions, opened } = usePage<SharedProps & AntreanProps>()
        .props;
    const t = useT();

    return (
        <div className="flex flex-col gap-4">
            <DataTable
                columns={columns(t)}
                result={registrations}
                prop="registrations"
                caption={t('BerkasStaf.title')}
                searchPlaceholder={t('BerkasStaf.queue.search')}
                filters={[
                    {
                        key: 'status',
                        label: t('BerkasStaf.queue.status'),
                        allLabel: t('BerkasStaf.queue.allStatuses'),
                        options: statusOptions,
                    },
                    {
                        key: 'jenis',
                        label: t('BerkasStaf.queue.type'),
                        allLabel: t('BerkasStaf.queue.allTypes'),
                        options: typeOptions,
                    },
                    {
                        key: 'gelombang',
                        label: t('BerkasStaf.queue.wave'),
                        allLabel: t('BerkasStaf.queue.allWaves'),
                        options: waveOptions,
                    },
                ]}
                empty={
                    <EmptyState
                        compact
                        icon="file-search:rounded-bulk"
                        title={t('BerkasStaf.queue.emptyTitle')}
                        description={t('BerkasStaf.queue.emptyDescription')}
                    />
                }
                getRowId={(row) => String(row.id)}
            />

            <Sheet open={opened !== null} onOpenChange={(open) => !open && openRegistration(null)}>
                <SheetContent className="w-full overflow-y-auto sm:max-w-2xl">
                    {opened && (
                        <>
                            <SheetHeader>
                                <SheetTitle>{t('BerkasStaf.panel.title', { name: opened.name })}</SheetTitle>
                                <SheetDescription>
                                    {t('BerkasStaf.panel.description', { number: opened.number })}
                                </SheetDescription>
                                <div>
                                    <StatusBadge
                                        group="documents"
                                        status={opened.documentStatus}
                                        label={t(`BerkasStaf.progress.${opened.documentStatus}`)}
                                    />
                                </div>
                            </SheetHeader>
                            <div className="px-4 pb-6">
                                <DocumentsPanel {...opened.panel} />
                            </div>
                        </>
                    )}
                </SheetContent>
            </Sheet>
        </div>
    );
}

function columns(t: TFunction): DataTableColumn<QueueRow>[] {
    return [
        {
            accessorKey: 'name',
            header: t('BerkasStaf.queue.name'),
            enableSorting: false,
            meta: { card: 'title' },
            cell: ({ row }) => (
                <div className="flex flex-col">
                    <span className="font-medium">{row.original.name}</span>
                    <span className="text-sm text-muted-foreground">
                        {[row.original.number, row.original.wave].filter(Boolean).join(' · ')}
                    </span>
                </div>
            ),
        },
        {
            id: 'waiting',
            accessorKey: 'waitingCount',
            header: t('BerkasStaf.queue.waiting'),
            enableSorting: false,
            meta: { cardLabel: t('BerkasStaf.queue.waiting') },
            cell: ({ row }) =>
                row.original.waitingCount > 0 ? (
                    <div className="flex flex-col">
                        <span className="font-medium">
                            {t('BerkasStaf.queue.waitingCount', { count: row.original.waitingCount })}
                        </span>
                        {row.original.waitingSince && (
                            <span className="text-xs text-muted-foreground">
                                {t('BerkasStaf.queue.since', {
                                    date: formatDate(row.original.waitingSince, 'id', { dateStyle: 'medium' }),
                                })}
                            </span>
                        )}
                    </div>
                ) : (
                    <span className="text-muted-foreground">{t('BerkasStaf.queue.waitingNone')}</span>
                ),
        },
        {
            id: 'documentStatus',
            accessorKey: 'documentStatus',
            header: t('BerkasStaf.queue.progress'),
            enableSorting: false,
            meta: { card: 'field', cardLabel: t('BerkasStaf.queue.progress') },
            cell: ({ row }) => (
                <StatusBadge
                    group="documents"
                    status={row.original.documentStatus}
                    label={t(`BerkasStaf.progress.${row.original.documentStatus}`)}
                />
            ),
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">{t('BerkasStaf.queue.open')}</span>,
            enableSorting: false,
            meta: { card: 'actions' },
            cell: ({ row }) => (
                <Button
                    variant="outline"
                    size="sm"
                    onClick={() => openRegistration(row.original.id)}
                    aria-label={t('BerkasStaf.queue.openLabel', { name: row.original.name })}
                >
                    <Icon name="file-attachment" aria-hidden />
                    {t('BerkasStaf.queue.open')}
                </Button>
            ),
        },
    ];
}

Antrean.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
