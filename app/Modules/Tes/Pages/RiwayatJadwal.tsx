import { router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, StatusBadge, type DataTableColumn } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { ChangeCard } from './penjadwalan/ChangeCard';
import { ChangeLine } from './penjadwalan/ChangeLine';
import { kindTones, rangeUrl } from './penjadwalan/logic';
import type { ChangeRow, RiwayatJadwalProps } from './penjadwalan/types';

/**
 * Riwayat Jadwal (/admin/tes/riwayat-jadwal, tes.kehadiran): every seat given, moved or removed, newest
 * first: when, who, from → to, why and by whom. Search by number or name, filter by kind and date range.
 */
export default function RiwayatJadwal() {
    const page = usePage<RiwayatJadwalProps>();
    const { changes, range, kinds } = page.props;
    const t = useT();

    const setRange = (next: { dari: string; sampai: string }) =>
        router.get(
            rangeUrl(page.url, next),
            {},
            { preserveState: true, preserveScroll: true, replace: true, only: ['changes', 'range'] },
        );

    const columns: DataTableColumn<ChangeRow>[] = [
        {
            id: 'waktu',
            header: t('TesPenjadwalan.colWhen'),
            cell: ({ row }) => (
                <div className="flex flex-col gap-0.5 whitespace-nowrap">
                    <span>{row.original.day}</span>
                    <span className="text-xs text-muted-foreground">{row.original.time}</span>
                </div>
            ),
        },
        {
            id: 'pendaftar',
            header: t('TesPenjadwalan.colApplicant'),
            enableSorting: false,
            cell: ({ row }) => {
                const { applicant } = row.original;

                return (
                    <div className="flex max-w-56 min-w-36 flex-col gap-0.5 whitespace-normal">
                        <a
                            href={applicant.url ?? applicant.schedule}
                            className="font-medium underline-offset-4 hover:underline focus-visible:underline"
                        >
                            {applicant.name}
                        </a>
                        <span className="font-mono text-xs text-muted-foreground">{applicant.number}</span>
                    </div>
                );
            },
        },
        {
            id: 'jenis',
            header: t('TesPenjadwalan.colKind'),
            enableSorting: false,
            cell: ({ row }) => (
                <StatusBadge
                    group="scheduleChange"
                    status={row.original.kind}
                    label={row.original.kindLabel}
                    tone={kindTones[row.original.kind] ?? 'neutral'}
                />
            ),
        },
        {
            id: 'perubahan',
            header: t('TesPenjadwalan.colChange'),
            enableSorting: false,
            cell: ({ row }) => <ChangeLine from={row.original.from} to={row.original.to} />,
        },
        {
            id: 'alasan',
            header: t('TesPenjadwalan.colReason'),
            enableSorting: false,
            cell: ({ row }) => (
                <span className="block max-w-56 min-w-36 whitespace-normal">
                    {row.original.reason ?? t('TesPenjadwalan.none')}
                </span>
            ),
        },
        {
            id: 'oleh',
            header: t('TesPenjadwalan.colBy'),
            enableSorting: false,
            cell: ({ row }) => <span className="block min-w-24 whitespace-normal">{row.original.by}</span>,
        },
    ];

    const dated = range.dari !== '' || range.sampai !== '';

    return (
        <DataTable
            columns={columns}
            result={changes}
            prop="changes"
            caption={t('TesPenjadwalan.logTable')}
            searchPlaceholder={t('TesPenjadwalan.searchLabel')}
            getRowId={(row) => String(row.id)}
            card={(row) => <ChangeCard row={row} />}
            filters={[
                {
                    key: 'jenis',
                    label: t('TesPenjadwalan.kindFilter'),
                    allLabel: t('TesPenjadwalan.allKinds'),
                    options: kinds,
                },
            ]}
            toolbar={
                <div className="flex w-full flex-wrap items-end gap-2 sm:w-auto">
                    <div className="grid flex-1 gap-1 sm:flex-none">
                        <Label htmlFor="riwayat-dari" className="text-xs text-muted-foreground">
                            {t('TesPenjadwalan.logFrom')}
                        </Label>
                        <Input
                            id="riwayat-dari"
                            type="date"
                            value={range.dari}
                            max={range.sampai || undefined}
                            onChange={(event) => setRange({ ...range, dari: event.target.value })}
                            className="sm:w-40"
                        />
                    </div>
                    <div className="grid flex-1 gap-1 sm:flex-none">
                        <Label htmlFor="riwayat-sampai" className="text-xs text-muted-foreground">
                            {t('TesPenjadwalan.logTo')}
                        </Label>
                        <Input
                            id="riwayat-sampai"
                            type="date"
                            value={range.sampai}
                            min={range.dari || undefined}
                            onChange={(event) => setRange({ ...range, sampai: event.target.value })}
                            className="sm:w-40"
                        />
                    </div>
                    {dated && (
                        <Button type="button" variant="ghost" onClick={() => setRange({ dari: '', sampai: '' })}>
                            <Icon name="cancel-01" />
                            {t('TesPenjadwalan.clearDates')}
                        </Button>
                    )}
                </div>
            }
            empty={
                dated ? (
                    <EmptyState
                        compact
                        icon="search-remove:rounded-bulk"
                        title={t('TesPenjadwalan.rangeEmptyTitle')}
                        description={t('TesPenjadwalan.rangeEmptyText')}
                        action={
                            <Button type="button" variant="outline" onClick={() => setRange({ dari: '', sampai: '' })}>
                                {t('TesPenjadwalan.clearDates')}
                            </Button>
                        }
                    />
                ) : (
                    <EmptyState
                        compact
                        icon="time-schedule:rounded-bulk"
                        title={t('TesPenjadwalan.logEmptyTitle')}
                        description={t('TesPenjadwalan.logEmptyText')}
                    />
                )
            }
        />
    );
}

RiwayatJadwal.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
