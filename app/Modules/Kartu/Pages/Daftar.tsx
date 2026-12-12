import { router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, StatusBadge, useConfirm, type DataTableColumn } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { TableResult } from '@/lib/table-query';
import type { PageProps } from '@/types';

export interface CardRow {
    /** Registration id. */
    id: number;
    number: string;
    name: string;
    className: string;
    wave: string;
    cancelled: boolean;
    statusLabel: string;
    /** The active card, or null when none was printed or downloaded yet. */
    card: { since: string; lastSeen: string | null } | null;
    links: {
        /** pendaftar.detail, when the user may view registrations. */
        detail: string | null;
        /** kartu.cetak (PDF, new tab); null for a cancelled registration. */
        print: string | null;
        /** kartu.baru (POST); null without an active card or for a cancelled registration. */
        renew: string | null;
    };
}

export type KartuDaftarProps = PageProps<{
    cards: TableResult<CardRow>;
    /** Result of a pasted card code: whose card it is (active or an old revoked one), or unknown. */
    codeMatch: 'active' | 'revoked' | 'unknown' | null;
    filters: { classes: Array<{ value: string; label: string }>; waves: Array<{ value: string; label: string }> };
}>;

const codeMessages = {
    active: {
        key: 'Kartu.codeActive',
        className:
            'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-100',
    },
    revoked: {
        key: 'Kartu.codeRevoked',
        className:
            'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100',
    },
    unknown: {
        key: 'Kartu.codeUnknown',
        className: 'border-red-200 bg-red-50 text-red-900 dark:border-red-900 dark:bg-red-950 dark:text-red-100',
    },
} as const;

/**
 * Daftar Kartu (/admin/kartu): registrations of the current academic year with their card. Search by
 * number or name, or paste a card code or address to find its owner. Print (new tab) and "Buat kartu baru"
 * (the old QR stops working) for staff with kartu.cetak.
 */
export default function Daftar() {
    const { cards, codeMatch, filters } = usePage<KartuDaftarProps>().props;
    const t = useT();
    const { confirm, dialog } = useConfirm();

    const renew = async (row: CardRow) => {
        if (!row.links.renew) return;
        const ok = await confirm({
            title: t('Kartu.renewConfirm', [row.name]),
            description: t('Kartu.renewConfirmText'),
            confirmLabel: t('Kartu.renew'),
            tone: 'destructive',
        });
        if (ok) {
            router.post(row.links.renew, {}, { preserveScroll: true });
        }
    };

    const columns: DataTableColumn<CardRow>[] = [
        {
            id: 'nomor',
            header: t('Kartu.colApplicant'),
            cell: ({ row }) => (
                <div className="min-w-44">
                    {row.original.links.detail ? (
                        <a href={row.original.links.detail} className="font-medium hover:underline">
                            {row.original.name}
                        </a>
                    ) : (
                        <p className="font-medium">{row.original.name}</p>
                    )}
                    <p className="text-muted-foreground">{row.original.number}</p>
                    {row.original.cancelled && (
                        <StatusBadge
                            group="applicant"
                            status="cancelled"
                            label={t('Kartu.cancelledBadge')}
                            className="mt-1"
                        />
                    )}
                </div>
            ),
        },
        {
            id: 'kelas',
            header: t('Kartu.colClass'),
            enableSorting: false,
            cell: ({ row }) => (
                <div className="whitespace-nowrap">
                    <p>{row.original.className}</p>
                    <p className="text-muted-foreground">{row.original.wave}</p>
                </div>
            ),
        },
        {
            id: 'kartu',
            header: t('Kartu.colCard'),
            cell: ({ row }) =>
                row.original.card ? (
                    <div className="whitespace-nowrap">
                        <StatusBadge group="card" status="active" label={t('Kartu.cardActive')} tone="success" />
                        <p className="mt-1 text-muted-foreground">{t('Kartu.cardSince', [row.original.card.since])}</p>
                    </div>
                ) : (
                    <StatusBadge group="card" status="none" label={t('Kartu.cardNone')} tone="neutral" />
                ),
        },
        {
            id: 'dipindai',
            header: t('Kartu.colLastSeen'),
            cell: ({ row }) => (
                <span className="whitespace-nowrap">
                    {row.original.card ? (row.original.card.lastSeen ?? t('Kartu.cardNeverSeen')) : '–'}
                </span>
            ),
        },
        {
            id: 'aksi',
            header: () => <span className="sr-only">{t('Kartu.colActions')}</span>,
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex justify-end gap-2">
                    {row.original.links.print && (
                        <Button variant="outline" size="sm" asChild>
                            <a
                                href={row.original.links.print}
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label={t('Kartu.printFor', [row.original.name])}
                            >
                                <Icon name="printer" />
                                {t('Kartu.print')}
                            </a>
                        </Button>
                    )}
                    {row.original.links.renew && (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => void renew(row.original)}
                            aria-label={t('Kartu.renewFor', [row.original.name])}
                        >
                            <Icon name="refresh" />
                            {t('Kartu.renew')}
                        </Button>
                    )}
                </div>
            ),
        },
    ];

    return (
        <div className="flex flex-col gap-4">
            {codeMatch && (
                <p role="status" className={`rounded-md border px-4 py-3 text-sm ${codeMessages[codeMatch].className}`}>
                    {t(codeMessages[codeMatch].key)}
                </p>
            )}
            <DataTable
                columns={columns}
                result={cards}
                prop="cards"
                caption={t('Kartu.listTable')}
                searchPlaceholder={t('Kartu.searchLabel')}
                getRowId={(row) => String(row.id)}
                filters={[
                    {
                        key: 'kelas',
                        label: t('Kartu.classFilter'),
                        allLabel: t('Kartu.allClasses'),
                        options: filters.classes,
                    },
                    {
                        key: 'gelombang',
                        label: t('Kartu.waveFilter'),
                        allLabel: t('Kartu.allWaves'),
                        options: filters.waves,
                    },
                    {
                        key: 'kartu',
                        label: t('Kartu.cardFilter'),
                        allLabel: t('Kartu.allCards'),
                        options: [
                            { value: 'belum', label: t('Kartu.cardFilterNone') },
                            { value: 'aktif', label: t('Kartu.cardFilterOn') },
                        ],
                    },
                ]}
                empty={
                    <EmptyState
                        compact
                        icon="student-card:rounded-bulk"
                        title={t('Kartu.emptyTitle')}
                        description={t('Kartu.emptyText')}
                    />
                }
            />
            {dialog}
        </div>
    );
}

Daftar.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
