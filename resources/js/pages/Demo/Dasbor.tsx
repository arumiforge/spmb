import type { ReactNode } from 'react';

import { DataTable, EmptyState, StatusBadge, type DataTableColumn } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon, type IconName } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { formatNumber } from '@/lib/locale';
import type { TableResult } from '@/lib/table-query';

/**
 * Demo dashboard (stage R3): shows the admin shell and the shared kits with made-up data until the real
 * dashboard module arrives. Staff screens are Indonesian only (D-109).
 */

export interface DemoRow {
    id: number;
    nama: string;
    asal: string;
    jalur: string;
    berkas: 'incomplete' | 'pending' | 'complete';
}

const ROWS: DemoRow[] = [
    { id: 1, nama: 'Ahmad Fauzi', asal: 'SD Negeri 1 Contoh', jalur: 'Reguler', berkas: 'complete' },
    { id: 2, nama: 'Siti Rahmawati', asal: 'MI Contoh', jalur: 'Prestasi', berkas: 'pending' },
    { id: 3, nama: 'Budi Santoso', asal: 'SD Negeri 2 Contoh', jalur: 'Reguler', berkas: 'incomplete' },
    { id: 4, nama: 'Dewi Lestari', asal: 'SD Swasta Contoh', jalur: 'Afirmasi', berkas: 'complete' },
];

const BERKAS_LABEL: Record<DemoRow['berkas'], string> = {
    incomplete: 'Belum lengkap',
    pending: 'Sedang diperiksa',
    complete: 'Lengkap',
};

/** Sample data in the shape TableParams::paginate() sends: one page, nothing to sort, so no reloads. */
const demoResult: TableResult<DemoRow> = {
    data: ROWS,
    meta: {
        page: 1,
        perPage: 25,
        total: ROWS.length,
        lastPage: 1,
        sort: null,
        q: '',
        filters: {},
        sortable: [],
        defaultSort: null,
        perPageOptions: [25],
        defaultPerPage: 25,
    },
};

const columns: DataTableColumn<DemoRow>[] = [
    { accessorKey: 'nama', header: 'Nama' },
    { accessorKey: 'asal', header: 'Asal sekolah' },
    { accessorKey: 'jalur', header: 'Jalur' },
    {
        accessorKey: 'berkas',
        header: 'Berkas',
        cell: ({ row }) => (
            <StatusBadge group="documents" status={row.original.berkas} label={BERKAS_LABEL[row.original.berkas]} />
        ),
    },
];

const STATS: Array<{ label: string; value: number; note: string; icon: IconName }> = [
    { label: 'Pendaftar', value: 128, note: 'Semua jalur', icon: 'user-multiple:rounded-bulk' },
    { label: 'Berkas lengkap', value: 96, note: 'Siap diverifikasi', icon: 'task-done-02:rounded-bulk' },
    { label: 'Jadwal tes', value: 3, note: 'Minggu ini', icon: 'calendar-03:rounded-bulk' },
];

export default function Dasbor() {
    return (
        <div className="flex flex-col gap-6">
            <p className="text-muted-foreground">Halaman contoh. Angka dan nama di bawah ini bukan data sungguhan.</p>

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {STATS.map((stat) => (
                    <Card key={stat.label}>
                        <CardHeader className="flex flex-row items-center justify-between gap-2">
                            <CardDescription>{stat.label}</CardDescription>
                            <Icon name={stat.icon} className="size-5 text-muted-foreground" aria-hidden />
                        </CardHeader>
                        <CardContent>
                            <p className="text-3xl font-semibold tabular-nums">{formatNumber(stat.value, 'id')}</p>
                            <p className="text-sm text-muted-foreground">{stat.note}</p>
                        </CardContent>
                    </Card>
                ))}
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Pendaftar terbaru</CardTitle>
                    <CardDescription>Contoh tabel dengan data buatan.</CardDescription>
                </CardHeader>
                <CardContent>
                    <DataTable
                        columns={columns}
                        result={demoResult}
                        prop="contoh"
                        searchable={false}
                        caption="Daftar pendaftar contoh"
                        getRowId={(row) => String(row.id)}
                    />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Pengumuman</CardTitle>
                </CardHeader>
                <CardContent>
                    <EmptyState
                        compact
                        icon="inbox:rounded-bulk"
                        title="Belum ada pengumuman"
                        description="Pengumuman untuk calon murid akan tampil di sini."
                        action={
                            <Button variant="outline" disabled>
                                Tulis pengumuman
                            </Button>
                        }
                    />
                </CardContent>
            </Card>
        </div>
    );
}

Dasbor.layout = (page: ReactNode) => (
    <AdminLayout title="Dasbor" description="Ringkasan penerimaan murid baru.">
        {page}
    </AdminLayout>
);
