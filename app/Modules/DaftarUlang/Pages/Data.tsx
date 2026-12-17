import { router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, StatusBadge, type DataTableColumn, type DataTableFilter } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { exportUrl } from '@modules/Pendaftaran/Pages/Admin/list/export-url';

import { AREAS } from './data/areas';
import { ReregistrationCard } from './data/ReregistrationCard';
import type { DataProps, ReregistrationRow } from './data/types';

const STATUS = ['belum', 'dalam_proses', 'sudah', 'mengundurkan_diri', 'batal'];
const ADMINISTRATION = ['belum_lengkap', 'lengkap', 'ditutup'];
const INTERVIEW = ['belum', 'dalam_proses', 'selesai', 'pengecualian_disetujui'];

/**
 * Data Daftar Ulang (overhaul stage 15, D-160): the children of one academic year who may re-register, with the
 * counts per re-registration status, filters (wave, class, statuses), search by name or number, and the Excel
 * download. The name opens the workspace for users who process re-registration. Interview status only (D-126).
 */
export default function Data() {
    const page = usePage<DataProps>();
    const { reregistrations, counts, years, year, options, links } = page.props;
    const t = useT();
    const statusOptions = (group: string, codes: string[]) =>
        codes.map((code) => ({ value: code, label: t(`Status.${group}.${code}`) }));
    const activeStatus = reregistrations.meta.filters.status ?? null;

    const columns: DataTableColumn<ReregistrationRow>[] = [
        {
            id: 'nomor',
            header: t('DaftarUlangData.columns.number'),
            cell: ({ row }) => <span className="font-mono whitespace-nowrap tabular-nums">{row.original.number}</span>,
        },
        {
            id: 'nama',
            header: t('DaftarUlangData.columns.name'),
            cell: ({ row }) =>
                row.original.url ? (
                    <a
                        href={row.original.url}
                        className="block min-w-40 font-medium underline-offset-4 hover:underline focus-visible:underline"
                        aria-label={t('DaftarUlangData.open', [row.original.name])}
                    >
                        {row.original.name}
                    </a>
                ) : (
                    <span className="block min-w-40 font-medium">{row.original.name}</span>
                ),
        },
        {
            id: 'kelas',
            header: t('DaftarUlangData.columns.class'),
            enableSorting: false,
            cell: ({ row }) => <span className="whitespace-nowrap">{row.original.className}</span>,
        },
        {
            id: 'gelombang',
            header: t('DaftarUlangData.columns.wave'),
            enableSorting: false,
            cell: ({ row }) => <span className="whitespace-nowrap">{row.original.waveName}</span>,
        },
        ...AREAS.map((area): DataTableColumn<ReregistrationRow> => ({
            id: `status-${area.key}`,
            header: t(`DaftarUlangData.columns.${area.key}`),
            enableSorting: false,
            cell: ({ row }) => <StatusBadge group={area.group} status={row.original[area.field]} />,
        })),
        {
            id: 'konfirmasi',
            header: t('DaftarUlangData.columns.confirmedAt'),
            cell: ({ row }) => (
                <span className="whitespace-nowrap">{row.original.confirmedAt ?? t('DaftarUlangData.notYet')}</span>
            ),
        },
        {
            id: 'bukti',
            header: t('DaftarUlangData.columns.proofNumber'),
            enableSorting: false,
            cell: ({ row }) => (
                <span className="font-mono whitespace-nowrap tabular-nums">{row.original.proofNumber ?? '–'}</span>
            ),
        },
    ];

    const filters: DataTableFilter[] = [
        {
            key: 'gelombang',
            label: t('DaftarUlangData.filters.wave'),
            allLabel: t('DaftarUlangData.filters.allWaves'),
            options: options.waves,
        },
        {
            key: 'kelas',
            label: t('DaftarUlangData.filters.class'),
            allLabel: t('DaftarUlangData.filters.allClasses'),
            options: options.classes,
        },
        {
            key: 'status',
            label: t('DaftarUlangData.filters.status'),
            allLabel: t('DaftarUlangData.filters.allStatus'),
            options: statusOptions('reregistration', STATUS),
        },
        {
            key: 'berkas',
            label: t('DaftarUlangData.filters.administration'),
            allLabel: t('DaftarUlangData.filters.allAdministration'),
            options: statusOptions('administration', ADMINISTRATION),
        },
        {
            key: 'wawancara',
            label: t('DaftarUlangData.filters.interview'),
            allLabel: t('DaftarUlangData.filters.allInterview'),
            options: statusOptions('interview', INTERVIEW),
        },
    ];

    return (
        <div className="flex min-w-0 flex-col gap-4">
            {years.length > 1 && year && (
                <div className="flex max-w-xs flex-col gap-2">
                    <Label htmlFor="pilih-tahun">{t('DaftarUlangData.year')}</Label>
                    <Select
                        value={String(year.id)}
                        onValueChange={(value) => router.get(links.index, { tahun: value })}
                    >
                        <SelectTrigger id="pilih-tahun" className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {years.map((option) => (
                                <SelectItem key={option.id} value={String(option.id)}>
                                    {option.isCurrent ? t('DaftarUlangData.yearCurrent', [option.code]) : option.code}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
            )}

            <Card className="gap-4 py-4">
                <CardContent className="px-4">
                    <ul
                        className="grid grid-cols-2 gap-2 sm:grid-cols-4 xl:grid-cols-7"
                        aria-label={t('DaftarUlangData.counts.label')}
                    >
                        <CountTile label={t('DaftarUlangData.counts.total')} count={counts.total} countKey="total" />
                        {counts.statuses.map((item) => (
                            <CountTile
                                key={item.value}
                                label={t(`Status.reregistration.${item.value}`)}
                                count={item.count}
                                countKey={item.value}
                                href={item.url}
                                active={activeStatus === item.value}
                            />
                        ))}
                        <CountTile
                            label={t('DaftarUlangData.counts.interviewDone')}
                            count={counts.interviewDone}
                            countKey="interviewDone"
                        />
                    </ul>
                </CardContent>
            </Card>

            <DataTable
                columns={columns}
                result={reregistrations}
                prop="reregistrations"
                caption={t('DaftarUlangData.tableLabel')}
                searchPlaceholder={t('DaftarUlangData.searchLabel')}
                getRowId={(row) => String(row.id)}
                card={(row) => <ReregistrationCard row={row} />}
                filters={filters}
                toolbar={
                    <>
                        <Button variant="outline" asChild>
                            <a href={exportUrl(links.export, page.url)} download>
                                <Icon name="file-export" />
                                {t('DaftarUlangData.exportButton')}
                            </a>
                        </Button>
                        {links.lookup && (
                            <Button asChild>
                                <a href={links.lookup}>
                                    <Icon name="qr-code" />
                                    {t('DaftarUlangData.lookup')}
                                </a>
                            </Button>
                        )}
                    </>
                }
                empty={
                    <EmptyState
                        compact
                        icon="user-multiple:rounded-bulk"
                        title={year ? t('DaftarUlangData.emptyTitle') : t('DaftarUlangData.noYearTitle')}
                        description={year ? t('DaftarUlangData.emptyText') : t('DaftarUlangData.noYear')}
                    />
                }
            />
        </div>
    );
}

Data.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

function CountTile({
    label,
    count,
    countKey,
    href,
    active = false,
}: {
    label: string;
    count: number;
    countKey: string;
    href?: string;
    active?: boolean;
}) {
    const body = (
        <>
            <span className="block text-xs text-muted-foreground">{label}</span>
            <span className="block text-2xl font-semibold tabular-nums" data-count={countKey}>
                {count}
            </span>
        </>
    );
    const classes = cn('block rounded-md border bg-muted/30 p-2 text-center', active && 'border-primary bg-primary/5');

    return href ? (
        <li>
            <a
                href={href}
                className={cn(
                    classes,
                    'transition-colors hover:border-primary/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                )}
                aria-current={active ? 'true' : undefined}
            >
                {body}
            </a>
        </li>
    ) : (
        <li className={classes}>{body}</li>
    );
}
